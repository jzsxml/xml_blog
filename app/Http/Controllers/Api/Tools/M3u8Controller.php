<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\M3u8Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * m3u8 工具接口：解析 + 播放列表 / 分片 / 密钥代理。
 *
 * 代理地址都带签名与有效期；目标地址的 SSRF 校验在 M3u8Service 内完成，
 * 分片按流转发，不把整个视频读进 PHP 内存。
 */
class M3u8Controller extends Controller
{
    /**
     * POST /api/tools/m3u8/parse
     *
     * 解析播放列表：master 返回清晰度列表，媒体列表返回分片与加密信息。
     */
    public function parse(Request $request, M3u8Service $service): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ], [
            'url.required' => '请先粘贴 m3u8 链接。',
        ], [
            'url' => 'm3u8 链接',
        ]);

        try {
            $result = $service->parse($data['url']);
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($result);
    }

    /**
     * GET /api/tools/m3u8/playlist?u=&e=&s=
     *
     * 返回改写后的播放列表（所有资源地址都指向本站代理），给 hls.js 直接播放。
     */
    public function playlist(Request $request, M3u8Service $service): Response
    {
        $url = $this->verifiedUrl($request, $service, M3u8Service::KIND_PLAYLIST);

        try {
            $content = $service->playlist($url);
        } catch (InvalidArgumentException $exception) {
            abort(422, $exception->getMessage());
        }

        return response($content, 200, [
            'Content-Type' => 'application/vnd.apple.mpegurl; charset=utf-8',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }

    /**
     * GET /api/tools/m3u8/key?u=&e=&s=
     *
     * AES-128 的密钥代理（浏览器直连会被 CORS 拦掉）。
     */
    public function key(Request $request, M3u8Service $service): Response
    {
        $url = $this->verifiedUrl($request, $service, M3u8Service::KIND_KEY);

        try {
            $key = $service->key($url);
        } catch (InvalidArgumentException $exception) {
            abort(422, $exception->getMessage());
        }

        return response($key, 200, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, max-age=60',
        ]);
    }

    /**
     * GET /api/tools/m3u8/segment?u=&e=&s=
     *
     * 分片按流转发：先校验最终地址，再以不带 Referer 的请求取流。
     */
    public function segment(Request $request, M3u8Service $service): StreamedResponse
    {
        $url = $this->verifiedUrl($request, $service, M3u8Service::KIND_SEGMENT);

        try {
            $target = $service->mediaTarget($url);
        } catch (InvalidArgumentException $exception) {
            abort(422, $exception->getMessage());
        }

        $headers = [
            'Content-Type' => $target['type'] !== '' ? $target['type'] : 'video/mp2t',
            'Cache-Control' => 'private, max-age=0, no-store',
            'X-Accel-Buffering' => 'no',
        ];

        if ($target['length'] !== null) {
            $headers['Content-Length'] = $target['length'];
        }

        return response()->stream(function () use ($target): void {
            ignore_user_abort(true);

            $ch = curl_init($target['url']);

            $options = [
                CURLOPT_HTTPHEADER => [
                    'User-Agent: '.(string) config('tool_m3u8.user_agent'),
                    'Accept: */*',
                    'Accept-Encoding: identity',
                ],
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => (int) config('tool_m3u8.segment_timeout', 120),
                CURLOPT_LOW_SPEED_LIMIT => (int) config('tool_m3u8.segment_low_speed_limit', 1024),
                CURLOPT_LOW_SPEED_TIME => (int) config('tool_m3u8.segment_low_speed_time', 30),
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
            ];

            if ($target['ip'] !== null && defined('CURLOPT_RESOLVE')) {
                $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $target['host'], $target['port'], $target['ip'])];
            }

            curl_setopt_array($ch, $options);
            curl_exec($ch);
        }, 200, $headers);
    }

    /**
     * 校验代理签名并取出目标地址。
     */
    protected function verifiedUrl(Request $request, M3u8Service $service, string $kind): string
    {
        $url = (string) $request->query('u', '');
        $expires = (int) $request->query('e', 0);
        $signature = (string) $request->query('s', '');

        abort_unless(
            $url !== '' && $service->verify($kind, $url, $expires, $signature),
            403,
            '代理地址已失效，请重新解析后再试。',
        );

        return $url;
    }
}
