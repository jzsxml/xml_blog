<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\BilibiliVideoService;
use App\Support\PinnedHttpClient;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * B 站解析结果预览代理。
 *
 * GET /api/tools/video/stream?t=&e=&sig=
 *
 * CDN 常校验 Referer；浏览器直连直链容易 403，站内代理带 B 站 Referer 并钉住 DNS。
 */
class BilibiliVideoStreamController extends Controller
{
    public function __invoke(Request $request, BilibiliVideoService $service): StreamedResponse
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

        abort_if($meta === null, 502, '视频直链已失效，请重新解析获取。');

        $status = $meta['status'] === 206 ? 206 : 200;

        $responseHeaders = [
            'Content-Type' => $meta['type'] !== '' ? $meta['type'] : 'video/mp4',
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'private, max-age=0, no-transform',
            'X-Accel-Buffering' => 'no',
        ];

        if ($request->boolean('dl')) {
            $responseHeaders['Content-Disposition'] = 'attachment; filename="bilibili-video.mp4"';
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
     * @return list<string>
     */
    protected function requestHeaders(string $range = ''): array
    {
        $headers = [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'Accept: video/mp4,video/*;q=0.9,*/*;q=0.8',
            'Accept-Language: zh-CN,zh;q=0.9',
            'Referer: https://www.bilibili.com/',
            'Origin: https://www.bilibili.com',
        ];

        if ($range !== '') {
            $headers[] = 'Range: '.$range;
        }

        return $headers;
    }
}