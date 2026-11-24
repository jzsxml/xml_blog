<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Seeders\Concerns\SeedsPostData;
use Illuminate\Database\Seeder;

/**
 * 写入安全应急类文章（PHP2SHELL 等）。
 *
 * 正文数据在 database/seeders/data/security-posts.php，按 slug 幂等写入：
 * php artisan db:seed --class=SecurityPostSeeder
 *
 * 写入规则见 Concerns\SeedsPostData：不覆盖发布时间与浏览量，
 * 线上补文章时重复执行不会把「发布几天、已有阅读量」的文章改回今天发布。
 */
class SecurityPostSeeder extends Seeder
{
    use SeedsPostData;

    public function run(): void
    {
        $this->ensureCategory('tech-analysis', '技术分析', 'tech', '漏洞复盘、基础设施安全与运维处置的深度拆解。');

        $posts = require __DIR__.'/data/security-posts.php';

        $this->seedPostItems($posts);

        $this->command?->info('已写入 '.count($posts).' 篇安全应急文章，重复执行会按 slug 覆盖正文。');

        $this->clearPostCaches();
    }

    protected function ensureCategory(string $slug, string $name, ?string $parentSlug, ?string $description = null): void
    {
        $parentId = null;

        if ($parentSlug !== null && $parentSlug !== '') {
            $this->ensureCategory($parentSlug, '技术分享', null, '框架、工具与工程实践的心得记录。');
            $parentId = Category::where('slug', $parentSlug)->value('id');
        }

        Category::updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'description' => $description,
                'parent_id' => $parentId,
            ],
        );
    }
}
