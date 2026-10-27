<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\ShortVideoService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * 图集笔记「打包下载」：服务端按白名单抓取图片，打成一个 zip 返回。
 *
 * 小红书图文笔记常见 9~18 张图，逐张另存很费手；这里由服务端并发度很低地顺序抓取，
 * 前端一次点击即可拿到整包。地址只允许平台 CDN（ShortVideoService::isStreamableUrl），
 * 因此接口不能被当成任意转发 / 内网探测入口。
 */
class ShortVideoImagesController extends Controller
{
    /**
     * 单次最多打包张数。
     */
    public const MAX_IMAGES = 20;

    /**
     * 单张图片上限（字节）。
     */
    public const MAX_BYTES_PER_IMAGE = 10 * 1024 * 1024;

    /**
     * 整包上限（字节），避免一次请求把磁盘 / 带宽吃满。
     */
    public const MAX_TOTAL_BYTES = 60 * 1024 * 1024;

    public function __invoke(Request $request, ShortVideoService $service): BinaryFileResponse
    {
        $data = $request->validate([
            'urls' => ['required', 'array', 'min:1', 'max:'.self::MAX_IMAGES],
            'urls.*' => ['required', 'string', 'max:1024'],
            'name' => ['nullable', 'string', 'max:80'],
        ], [
            'urls.required' => '没有可打包的图片地址。',
            'urls.max' => '一次最多打包 '.self::MAX_IMAGES.' 张图片。',
        ], [
            'urls' => '图片地址',
            'name' => '文件名',
        ]);

        // 只放行平台 CDN 白名单，其余地址一律丢弃（不报错，交给下面的空检查统一提示）
        $urls = array_values(array_unique(array_filter(
            $data['urls'],
            fn (string $url): bool => $service->isStreamableUrl($url),
        )));

        abort_if($urls === [], 422, '图片地址不受支持，请重新解析后再试。');

        $path = tempnam(sys_get_temp_dir(), 'short-video-images-');

        abort_if($path === false, 500, '打包失败，请稍后重试。');

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            @unlink($path);

            abort(500, '打包失败，请稍后重试。');
        }

        $total = 0;
        $added = 0;

        foreach ($urls as $index => $url) {
            $remaining = self::MAX_TOTAL_BYTES - $total;

            if ($remaining <= 0) {
                break;
            }

            $binary = $this->fetch($url, min(self::MAX_BYTES_PER_IMAGE, $remaining));

            if ($binary === null) {
                continue;
            }

            $total += strlen($binary);
            $added++;

            $zip->addFromString($this->entryName($index + 1, $binary), $binary);
        }

        $zip->close();

        if ($added === 0) {
            @unlink($path);

            abort(422, '图片下载失败，直链可能已过期，请重新解析后再试。');
        }

        return response()
            ->download($path, $this->archiveName((string) ($data['name'] ?? '')), [
                'Content-Type' => 'application/zip',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * 压缩包内文件名：按抓取顺序编号，扩展名按真实 MIME 推断。
     */
    protected function entryName(int $index, string $binary): string
    {
        $extension = match ($this->mime($binary)) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/heic', 'image/heif' => 'heic',
            default => 'jpg',
        };

        return sprintf('%02d.%s', $index, $extension);
    }

    /**
     * 抓一张图片；失败、非图片、超限都返回 null。
     */
    protected function fetch(string $url, int $limit): ?string
    {
        $buffer = '';

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            // 不带 Referer：平台图片 CDN 对第三方 Referer 会返回 403
            CURLOPT_HTTPHEADER => [
                'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept: image/*,*/*;q=0.8',
                'Accept-Encoding: identity',
            ],
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$buffer, $limit): int {
                if (strlen($buffer) + strlen($chunk) > $limit) {
                    return -1;
                }

                $buffer .= $chunk;

                return strlen($chunk);
            },
        ]);

        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($ok === false || $status < 200 || $status >= 300 || $buffer === '') {
            return null;
        }

        // 直链过期时平台会返回 XML / HTML 错误页，必须确认拿到的是图片
        if (! str_starts_with($this->mime($buffer), 'image/')) {
            return null;
        }

        return $buffer;
    }

    protected function mime(string $binary): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($binary);

        return is_string($mime) ? $mime : '';
    }

    /**
     * 压缩包文件名：优先用笔记标题，去掉文件系统不接受的字符。
     */
    protected function archiveName(string $raw): string
    {
        $name = preg_replace('/[^\p{Han}\p{L}\p{N}._-]+/u', '-', $raw) ?? '';
        $name = trim($name, '-._');

        return ($name !== '' ? mb_substr($name, 0, 60) : 'xiaohongshu-images').'.zip';
    }
}
