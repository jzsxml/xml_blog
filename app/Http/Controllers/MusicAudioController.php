<?php

namespace App\Http\Controllers;

use App\Models\MusicTrack;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 输出音乐盒音频。
 *
 * 播放器要支持拖动进度条，必须实现 HTTP Range：这里按请求的字节区间返回 206，
 * 并带上 Accept-Ranges / Content-Range / Content-Length。
 * 音频放在私有磁盘（storage/app/private/music），因此无需执行 storage:link。
 *
 * 注意：参数名必须与路由参数 {music} 一致，走隐式模型绑定。
 * 不要改回 Route::bind + 自定义参数名——线上执行 route:cache 后 bind 会失效，
 * 导致拿到空模型并 404（历史上踩过一次）。
 */
class MusicAudioController extends Controller
{
    /**
     * 每次读取的字节数。
     */
    protected const CHUNK_SIZE = 8192;

    public function __invoke(Request $request, MusicTrack $music): Response
    {
        // 未发布的曲目只允许登录后台的人试听
        abort_unless($music->isPublished() || $request->user() !== null, 404);

        // 外链音频直接跳转，由对方服务器处理 Range
        if ($music->hasExternalAudio()) {
            return new RedirectResponse($music->audioUrl());
        }

        abort_unless($music->hasLocalAudio(), 404);

        $path = $music->audioPath();

        abort_unless(is_file($path), 404, '音频文件不存在或已被清理。');

        $size = (int) filesize($path);
        $mime = $music->audioMimeType();
        [$start, $end, $isPartial, $unsatisfiable] = $this->resolveRange(
            (string) $request->header('Range', ''),
            $size,
        );

        if ($unsatisfiable) {
            return response('', 416, [
                'Content-Range' => "bytes */{$size}",
                'Accept-Ranges' => 'bytes',
            ]);
        }

        $length = $end - $start + 1;

        $headers = [
            'Content-Type' => $mime,
            'Content-Length' => $length,
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'public, max-age=86400',
            'Content-Disposition' => 'inline; filename="'.rawurlencode($music->title).'"',
        ];

        if ($isPartial) {
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        return new StreamedResponse(function () use ($path, $start, $length): void {
            ignore_user_abort(true);

            $handle = fopen($path, 'rb');

            if ($handle === false) {
                return;
            }

            fseek($handle, $start);
            $remaining = $length;

            while ($remaining > 0 && ! feof($handle)) {
                $chunk = fread($handle, (int) min(self::CHUNK_SIZE, $remaining));

                if ($chunk === false || $chunk === '') {
                    break;
                }

                echo $chunk;
                $remaining -= strlen($chunk);

                if (connection_aborted() !== 0) {
                    break;
                }

                flush();
            }

            fclose($handle);
        }, $isPartial ? 206 : 200, $headers);
    }

    /**
     * 解析 Range 请求头。
     *
     * 支持 `bytes=0-499`、`bytes=500-`、`bytes=-500` 三种写法；
     * 没有 Range 时返回整个文件（200）。
     *
     * @return array{0: int, 1: int, 2: bool, 3: bool} [起始字节, 结束字节, 是否为部分内容, 是否无法满足]
     */
    protected function resolveRange(string $header, int $size): array
    {
        if ($size <= 0) {
            return [0, 0, false, true];
        }

        if (preg_match('/bytes=(\d*)-(\d*)/i', trim($header), $matches) !== 1) {
            return [0, $size - 1, false, false];
        }

        $from = $matches[1];
        $to = $matches[2];

        if ($from === '' && $to === '') {
            return [0, $size - 1, false, false];
        }

        if ($from === '') {
            // 末尾 N 字节：bytes=-500
            $length = (int) $to;

            if ($length <= 0) {
                return [0, 0, false, true];
            }

            $start = max(0, $size - $length);
            $end = $size - 1;
        } else {
            $start = (int) $from;
            $end = $to === '' ? $size - 1 : min((int) $to, $size - 1);
        }

        if ($start >= $size || $start > $end) {
            return [0, 0, false, true];
        }

        return [$start, $end, true, false];
    }
}
