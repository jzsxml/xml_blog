<?php

namespace Database\Seeders;

use App\Http\Controllers\SitemapController;
use App\Models\Resource;
use App\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * 写入 PDF 电子书资源（9 本计算机书）。
 *
 * 数据在 database/seeders/data/pdf-books.php，按 slug 幂等写入：
 * php artisan db:seed --class=BookResourceSeeder
 *
 * 文件要求：storage/app/private/resources/{slug}.pdf。
 * 缺失时按 original_name 从 config('resources.books_source') 复制
 * （默认 storage/app/imports/books，可用 BOOKS_SOURCE_DIR 覆盖），
 * 两端都找不到就跳过该书，不会写出一个下载 404 的记录。
 */
class BookResourceSeeder extends Seeder
{
    public function run(): void
    {
        $items = require __DIR__.'/data/pdf-books.php';

        $directory = storage_path('app/private/resources');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $created = 0;
        $updated = 0;
        $missing = [];

        foreach ($items as $item) {
            $path = 'resources/'.$item['slug'].'.pdf';
            $absolute = $directory.'/'.$item['slug'].'.pdf';

            if (! is_file($absolute) && ! $this->copyFromSource($item['original_name'], $absolute)) {
                $missing[] = $item['original_name'];

                continue;
            }

            $existing = Resource::query()->where('slug', $item['slug'])->first();

            // 新建时排到现有资源后面；已存在则保留后台调过的排序
            $sortOrder = $existing?->sort_order ?? (int) Resource::query()->max('sort_order') + 1;

            $resource = Resource::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'cover_image' => $this->cover($item['cover'] ?? null),
                    'content' => $item['content'],
                    'source_type' => 'file',
                    'file_path' => $path,
                    'original_name' => $item['original_name'],
                    'file_size' => (int) filesize($absolute),
                    'mime_type' => 'application/pdf',
                    'extension' => 'pdf',
                    'size_label' => null,
                    'netdisk_provider' => null,
                    'netdisk_url' => null,
                    'netdisk_code' => null,
                    'netdisk_tip' => null,
                    'status' => 'published',
                    'sort_order' => $sortOrder,
                ],
            );

            $resource->tags()->sync(Tag::resolveIds($item['tags'] ?? null));

            $resource->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->command?->info("PDF 电子书：新增 {$created} 本，更新 {$updated} 本。");

        if ($missing !== []) {
            $this->command?->warn('以下文件不存在，已跳过：'.implode('、', $missing));
            $this->command?->warn('请把 PDF 放进 '.str_replace('\\', '/', $this->sourceDirectory()).'，或放到 storage/app/private/resources 后重跑。');
        }

        // db:seed 默认不触发模型事件，这里显式让 sitemap 重新生成
        try {
            Cache::forget(SitemapController::CACHE_KEY);
        } catch (Throwable) {
            // 缓存不可用时忽略
        }
    }

    /**
     * 封面文件存在才写入，避免换环境后图片 404。
     */
    protected function cover(?string $cover): ?string
    {
        if (blank($cover)) {
            return null;
        }

        $relative = ltrim(parse_url($cover, PHP_URL_PATH) ?: '', '/');

        return is_file(public_path($relative)) ? $cover : null;
    }

    /**
     * 从待导入目录按原文件名复制 PDF。
     */
    protected function copyFromSource(string $originalName, string $target): bool
    {
        $source = $this->sourceDirectory().DIRECTORY_SEPARATOR.$originalName;

        if (! is_file($source)) {
            return false;
        }

        return copy($source, $target);
    }

    /**
     * 待导入的 PDF 目录，默认 storage/app/imports/books。
     */
    protected function sourceDirectory(): string
    {
        $directory = (string) config('resources.books_source', storage_path('app/imports/books'));

        return rtrim($directory, '/\\');
    }
}
