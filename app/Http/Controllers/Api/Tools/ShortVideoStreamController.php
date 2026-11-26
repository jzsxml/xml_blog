<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\ShortVideoService;
use App\Support\PinnedHttpClient;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 短视频素材预览代理。
 *
 * GET /api/tools/short-video/stream?t=&e=&sig=（兼容旧版 url=&e=&sig=）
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
        abort_unless(
            $service->verifyStreamAccess($request),
            403,
            '播放地址已失效，请重新解析获取。',
        );

        $url = (string) $service->resolveStreamTarget($request);

        abort_if(
            $url === '' || ! $service->isStreamableUrl($url),
            403,
            '播放地址已失效，请重新解析获取。',
        );

        $range = trim((string) $request->header('Range', ''));
        $headers = $this->requestHeaders($range);
        $client = PinnedHttpClient::openInternet();
        $allow = static fn (string $candidate): bool => $service->isStreamableUrl($candidate);

        $meta = $client->probe($url, $headers, 10, 20, 5, $allow);

        abort_if($meta === null, 502, '素材直链已失效，请重新解析获取。');

        $status = $meta['status'] === 206 ? 206 : 200;

        $responseHeaders = [
            'Content-Type' => $meta['type'] !== '' ? $meta['type'] : 'video/mp4',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=0, no-transform',
            'X-Accel-Buffering' => 'no',
        ];

        if ($request->boolean('dl')) {
            $fallback = str_starts_with((string) $meta['type'], 'image/') ? 'image.jpg' : 'media';
            $responseHeaders['Content-Disposition'] = 'attachment; filename="'
                .$this->downloadName((string) $request->query('fn', ''), $fallback).'"';
        }

        if ($meta['length'] !== null) {
            $responseHeaders['Content-Length'] = $meta['length'];
        }

        if ($meta['range'] !== null && $status === 206) {
            $responseHeaders['Content-Range'] = $meta['range'];
        }

        $streamUrl = $meta['url'];

        return response()->stream(function () use ($client, $streamUrl, $headers, $allow): void {
            ignore_user_abort(true);

            $client->streamResolved(
                $streamUrl,
                $headers,
                10,
                120,
                $allow,
                function (string $chunk): int {
                    echo $chunk;

                    if (connection_aborted() !== 0) {
                        return -1;
                    }

                    flush();

                    return strlen($chunk);
                },
            );
        }, $status, $responseHeaders);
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
