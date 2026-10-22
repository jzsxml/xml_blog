<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\MusicService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 试听代理。
 *
 * GET /api/tools/music/stream?url=&e=&sig=
 *
 * 为什么不让浏览器直接播平台直链：
 *  1. 平台直链多为 http（酷狗尤其明显），https 站点直接播会被浏览器按混合内容拦掉；
 *  2. 直链里带着与设备相关的令牌参数，不适合原样暴露在页面源码里。
 *
 * 代理透传 Range，拖动进度条照常工作；签名与有效期限制避免接口被当成开放代理。
 * 直链已经在 MusicPlayController 里解析好并写进签名，这里只负责转发，不再回平台解析。
 */
class MusicStreamController extends Controller
{
    public function __invoke(Request $request, MusicService $music): StreamedResponse
    {
        $url = (string) $request->query('url', '');
        $expires = (int) $request->query('e', 0);
        $signature = (string) $request->query('sig', '');

        abort_unless(
            $music->verifyStreamRequest($url, $expires, $signature),
            403,
            '试听地址已失效，请重新获取。',
        );

        // 用浏览器发来的同一段 Range 探测，保证下面透传的头与实际返回的内容一致
        $range = trim((string) $request->header('Range', ''));
        $meta = $this->probe($url, $range);

        abort_if($meta === null, 502, '平台试听地址已失效，请重新获取。');

        $status = $meta['status'] === 206 ? 206 : 200;

        $headers = [
            'Content-Type' => $meta['type'] !== '' ? $meta['type'] : 'audio/mpeg',
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => 'inline',
            // 试听过程中会连续发起多次 Range 请求，交给浏览器缓存更省事；
            // 但地址是签名的、会过期，因此不让中间层缓存
            'Cache-Control' => 'private, max-age=0, no-transform',
            'X-Accel-Buffering' => 'no',
        ];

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
     * 探测试听地址的最终状态码与响应头。
     *
     * 平台直链可能经过多次 302 才落到 CDN，只保留最后一个响应块；正文读满 2KB 就断开，
     * 避免为了取几个响应头把整首歌下完。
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
     * 取流请求头。
     *
     * 刻意不发 Referer：实测酷狗 CDN 对带第三方 Referer 的请求仍然放行，
     * 但平台策略随时可能收紧，不带来源更接近「直接访问直链」的行为。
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
