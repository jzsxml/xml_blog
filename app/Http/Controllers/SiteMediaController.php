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

    public function __invoke(Request $request, string $path): StreamedResponse
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        abort_if(
            ! str_starts_with($path, self::DIRECTORY) || str_contains($path, '..'),
            404,
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            // 图片内容由后台维护，浏览器缓存一天，减少重复请求
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
