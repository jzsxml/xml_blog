<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\ShortVideoService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 短视频素材预览代理。
 *
 * GET /api/tools/short-video/stream?url=&e=&sig=
 *
 * 为什么要代理：平台 CDN（实测抖音 douyinvod 系）会校验 Referer，
 * 带第三方站点域名请求时直接返回 403，浏览器里的 <video> 因此无法播放；
 * 站内 <img referrerpolicy="no-referrer"> 能出图，但 <video> 的 Referer 受
 * 文档 Referrer-Policy / 重定向链影响，无法只靠属性保证。
 *
 * 这里由服务端以「不带 Referer」的请求头取流并转发给浏览器，同时透传 Range，
 * 拖动进度条、拖动预览都能正常工作；签名与有效期限制避免接口被当成开放转发使用。
 */
class ShortVideoStreamController extends Controller
{
    public function __invoke(Request $request, ShortVideoService $service): StreamedResponse
    {
        $url = (string) $request->query('url', '');
        $expires = (int) $request->query('e', 0);
        $signature = (string) $request->query('sig', '');

        abort_unless(
            $service->verifyStreamRequest($url, $expires, $signature),
            403,
            '播放地址已失效，请重新解析获取。',
        );

        // 用浏览器发来的同一段 Range 探测最终地址与响应头，保证下面透传的头与实际内容一致
        $range = trim((string) $request->header('Range', ''));
        $meta = $this->probe($url, $range);

        abort_if($meta === null, 502, '素材直链已失效，请重新解析获取。');

        $status = $meta['status'] === 206 ? 206 : 200;

        $headers = [
            'Content-Type' => $meta['type'] !== '' ? $meta['type'] : 'video/mp4',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=0, no-transform',
            'X-Accel-Buffering' => 'no',
        ];

        // 图片 / 视频「另存为」：带 dl=1 时按附件下载，文件名由前端传入（此处清洗）
        if ($request->boolean('dl')) {
            $fallback = str_starts_with((string) $meta['type'], 'image/') ? 'image.jpg' : 'media';
            $headers['Content-Disposition'] = 'attachment; filename="'
                .$this->downloadName((string) $request->query('fn', ''), $fallback).'"';
        }

        if ($meta['length'] !== null) {
            $headers['Content-Length'] = $meta['length'];
        }

        if ($meta['range'] !== null && $status === 206) {
            $headers['Content-Range'] = $meta['range'];
        }

        return response()->stream(function () use ($url, $range): void {
            ignore_user_abort(true);

            $ch = curl_init($url);

            curl_setopt_array($ch, [
                CURLOPT_HTTPHEADER => $this->requestHeaders($range),
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 5,
                CURLOPT_CONNECTTIMEOUT => 10,
                // 上游长时间不结束会一直占用 PHP-FPM worker，设置总超时与低速断流
                CURLOPT_TIMEOUT => 120,
                CURLOPT_LOW_SPEED_LIMIT => 1024,
                CURLOPT_LOW_SPEED_TIME => 30,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_WRITEFUNCTION => function ($ch, string $chunk): int {
                    echo $chunk;

                    if (connection_aborted() !== 0) {
                        return -1;
                    }

                    flush();

                    return strlen($chunk);
                },
            ]);

            curl_exec($ch);
        }, $status, $headers);
    }

    /**
     * 探测素材地址的最终状态码与响应头。
     *
     * 平台直链通常要经过 2 次 302（douyin → douyinvod → CDN），只读最后一个响应块；
     * 正文最多读取 2KB 后主动断开，避免把整个视频读进内存。
     *
     * @return array{status: int, type: string, length: ?string, range: ?string}|null
     */
    protected function probe(string $url, string $range): ?array
    {
        $current = [];
        $captured = null;
        $received = 0;

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER => $this->requestHeaders($range),
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$current, &$captured): int {
                $trim = trim($line);

                if ($trim === '') {
                    return strlen($line);
                }

                if (stripos($trim, 'HTTP/') === 0) {
                    $current = [];

                    return strlen($line);
                }

                [$name, $value] = array_pad(explode(':', $trim, 2), 2, '');
                $current[strtolower(trim($name))] = trim($value);
                $captured = $current;

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$received): int {
                $received += strlen($chunk);

                return $received > 2048 ? -1 : strlen($chunk);
            },
        ]);

        curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($status < 200 || $status >= 400 || $captured === null) {
            return null;
        }

        return [
            'status' => $status,
            'type' => (string) ($captured['content-type'] ?? ''),
            'length' => isset($captured['content-length']) ? (string) $captured['content-length'] : null,
            'range' => isset($captured['content-range']) ? (string) $captured['content-range'] : null,
        ];
    }

    /**
     * 清洗下载文件名：只保留中英文、数字与少量符号，避免头注入与非法字符。
     */
    protected function downloadName(string $raw, string $fallback): string
    {
        $name = preg_replace('/[^\p{Han}\p{L}\p{N}._-]+/u', '-', $raw) ?? '';
        $name = trim($name, '-._');

        return $name !== '' ? mb_substr($name, 0, 80) : $fallback;
    }

    /**
     * 取流请求头。
     *
     * 关键点：不发送 Referer —— 平台的 CDN 对带第三方 Referer 的请求直接返回 403。
     *
     * @return list<string>
     */
    protected function requestHeaders(string $range = ''): array
    {
        $headers = [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Accept: */*',
            'Accept-Encoding: identity',
        ];

        if ($range !== '') {
            $headers[] = 'Range: '.$range;
        }

        return $headers;
    }
}
