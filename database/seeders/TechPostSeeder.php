<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * 写入技术文章（Laravel / ThinkPHP / 前端 / Git / MySQL / Redis）。
 *
 * 正文数据在 database/seeders/data/tech-posts.php，按 slug 做 updateOrCreate，
 * 重复执行只更新内容，不会产生重复文章：
 * php artisan db:seed --class=TechPostSeeder
 */
class TechPostSeeder extends Seeder
{
    public function run(): void
    {
        $author = $this->author();
        $posts = require __DIR__.'/data/tech-posts.php';

        // 数据文件按「先写先排」排列，这里倒着算日期：越靠后的文章发布越晚，
        // 新增内容会自动排到列表前面，不用改动已有条目的顺序。
        $total = count($posts);

        foreach ($posts as $index => $item) {
            $post = Post::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $author->id,
                    'category_id' => $this->category($item['category'])?->id,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $this->withBodyImage($item),
                    // 封面与正文图都已落地到 public/images/posts，按 slug 命名，换服务器时随代码一起发布
                    'cover_image' => $this->imagePath($item['slug'], 'cover'),
                    'status' => 'published',
                    // 发布时间依次错开，列表页看起来像持续更新，也不会排成同一秒
                    'published_at' => now()->subDays(($total - $index) * 2)->setTime(9, 30),
                    'views' => random_int(30, 260),
                ],
            );

            $post->tags()->sync(Tag::resolveIds($item['tags']));
        }

        $this->command?->info('已写入 '.$total.' 篇技术文章（Laravel / ThinkPHP / 前端 / Git / MySQL / Redis），重复执行会按 slug 覆盖。');

        // 被 DatabaseSeeder 的 WithoutModelEvents 包裹时模型事件不触发，这里显式刷新一次首页统计缓存
        try {
            Cache::forget(AppServiceProvider::NAV_CACHE_KEY);
            Cache::forget(AppServiceProvider::HOME_STATS_CACHE_KEY);
        } catch (Throwable) {
            // 缓存不可用时忽略，下次请求会重新写入
        }
    }

    /**
     * 文章图片的站内绝对路径：public/images/posts/{slug}-{type}.webp。
     *
     * 图片统一用 WebP（质量 72，正文图压到 1000px 宽），比原 JPEG 体积小一半左右。
     */
    protected function imagePath(string $slug, string $type): string
    {
        return "/images/posts/{$slug}-{$type}.webp";
    }

    /**
     * 在正文第一段之后插入配图，避免图片直接顶在标题下面。
     *
     * 图注用 alt 承载，宽度 / 高度写死 1000×667，浏览器能提前算出占位高度，
     * 图片加载完成时不会把下面的正文顶下去（避免 CLS）。
     */
    protected function withBodyImage(array $item): string
    {
        $content = $item['content'];

        // 纯文本标题里有「：」这类字符，属性值用 e() 转义后再拼进 HTML
        $figure = sprintf(
            '<figure><img src="%s" alt="%s" loading="lazy" decoding="async" width="1000" height="667"></figure>',
            $this->imagePath($item['slug'], 'body'),
            e($item['title'].' 示意图')
        );

        $offset = strpos($content, '</p>');

        if ($offset === false) {
            return $figure.$content;
        }

        return substr_replace($content, '</p>'.$figure, $offset, 4);
    }

    /**
     * 优先使用已有作者；库中还没有用户时创建一个随机密码的占位作者。
     */
    protected function author(): User
    {
        $author = User::query()->orderBy('id')->first();

        if ($author) {
            return $author;
        }

        $this->command?->warn('数据库里还没有用户，已创建占位作者 admin@example.com（密码随机，请先重置再登录后台）。');

        return User::create([
            'name' => '站长',
            'email' => 'admin@example.com',
            'password' => Hash::make(Str::random(32)),
        ]);
    }

    /**
     * 分类缺失时按站点的多级结构补齐：技术分享 → 后端开发 → Laravel。
     */
    protected function category(string $slug): ?Category
    {
        if ($category = Category::where('slug', $slug)->first()) {
            return $category;
        }

        $definitions = [
            'tech' => ['name' => '技术分享', 'parent' => null],
            'tech-analysis' => ['name' => '技术分析', 'parent' => 'tech'],
            'backend' => ['name' => '后端开发', 'parent' => 'tech'],
            'frontend' => ['name' => '前端开发', 'parent' => 'tech'],
            'laravel' => ['name' => 'Laravel', 'parent' => 'backend'],
            'database' => ['name' => '数据库', 'parent' => 'backend'],
            'redis' => ['name' => 'Redis', 'parent' => 'backend'],
            'git' => ['name' => 'Git', 'parent' => 'tech'],
            'vue' => ['name' => 'Vue', 'parent' => 'frontend'],
            'react' => ['name' => 'React', 'parent' => 'frontend'],
        ];

        $definition = $definitions[$slug] ?? ['name' => $slug, 'parent' => null];

        if (! empty($definition['parent'])) {
            // 先确保父级存在，避免出现挂不上父级的孤儿分类
            $this->category($definition['parent']);
        }

        return Category::create([
            'name' => $definition['name'],
            'slug' => $slug,
            'description' => $definition['description'] ?? null,
            'parent_id' => empty($definition['parent'])
                ? null
                : Category::where('slug', $definition['parent'])->value('id'),
        ]);
    }
}
