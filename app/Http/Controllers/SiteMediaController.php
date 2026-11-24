<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 输出后台「网站配置」上传的图片（LOGO、标签图标、打赏二维码等）。
 *
 * 文件存放在私有磁盘 storage/app/private/site 下，通过本站路由按需输出，
 * 因此不需要执行 php artisan storage:link（Windows 下建软链接经常失败）。
 * 只允许读取 site 目录，并做了路径穿越防护。
 */
class SiteMediaController extends Controller
{
    /**
     * 允许对外输出的目录。
     */
    protected const DIRECTORY = 'site/';

    public function __invoke(Request $request): StreamedResponse
    {
        // 路径走 query（?path=site/xxx.png）而不用路由参数：URL 不再以图片扩展名结尾，
        // 避免被 Nginx 的静态文件 location 拦截（原因详见 routes/web.php 的注释）
        $path = ltrim(str_replace('\\', '/', (string) $request->query('path', '')), '/');

        abort_if(
            str_contains($path, "\0")
            || ! str_starts_with($path, self::DIRECTORY)
            || str_contains($path, '..'),
            404,
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        $full = $disk->path($path);
        $root = realpath($disk->path('site'));

        if ($root !== false) {
            $resolved = realpath($full);

            if ($resolved === false || ! str_starts_with($resolved, $root.DIRECTORY_SEPARATOR)) {
                abort(404);
            }
        }

        $headers = [
            // 图片内容由后台维护，浏览器缓存一天，减少重复请求
            'Cache-Control' => 'public, max-age=86400',
        ];

        // SVG 会与站点同源渲染，需明确类型并加上沙箱类响应头，作为上传时清洗之外的第二道防线
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
            $headers['Content-Type'] = 'image/svg+xml';
            $headers['X-Content-Type-Options'] = 'nosniff';
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
            $headers['Referrer-Policy'] = 'no-referrer';
        }

        return $disk->response($path, null, $headers);
    }
}
