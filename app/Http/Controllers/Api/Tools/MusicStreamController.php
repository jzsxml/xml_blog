<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\MusicService;
use App\Support\PinnedHttpClient;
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

        $range = trim((string) $request->header('Range', ''));
        $headers = $this->requestHeaders($range);
        $client = PinnedHttpClient::openInternet();
        $allow = static fn (string $candidate): bool => $music->isStreamable($candidate);

        $meta = $client->probe($url, $headers, 10, 20, 5, $allow);

        abort_if($meta === null, 502, '平台试听地址已失效，请重新获取。');

        $status = $meta['status'] === 206 ? 206 : 200;

        $responseHeaders = [
            'Content-Type' => $meta['type'] !== '' ? $meta['type'] : 'audio/mpeg',
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=0, no-transform',
            'X-Accel-Buffering' => 'no',
        ];

        if ($meta['length'] !== null) {
            $responseHeaders['Content-Length'] = $meta['length'];
        }

        if ($meta['range'] !== null && $status === 206) {
            $responseHeaders['Content-Range'] = $meta['range'];
        }

        $streamUrl = $meta['url'];

        return response()->stream(function () use ($client, $streamUrl, $headers, $allow): void {
            ignore_user_abort(true);

            $client->stream(
                $streamUrl,
                $headers,
                10,
                120,
                5,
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
     * 取流请求头。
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
