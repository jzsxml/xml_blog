<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => '站长',
                'password' => Hash::make('password'),
            ],
        );

        $categories = [
            ['name' => '技术分享', 'slug' => 'tech', 'description' => '框架、工具与工程实践的心得记录。'],
            ['name' => '生活随笔', 'slug' => 'life', 'description' => '关于日常、阅读与思考的碎碎念。'],
            ['name' => '产品设计', 'slug' => 'design', 'description' => '交互与视觉设计相关的笔记。'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }

        $posts = [
            [
                'category' => 'tech',
                'slug' => 'laravel-blog-data-model',
                'title' => 'Laravel 博客开发：从零搭好数据模型',
                'excerpt' => '用最少的表结构支撑一个博客：文章、分类与作者的关系设计。',
                'content' => '<p>一个博客的核心数据其实只有三张表：用户、分类和文章。</p>'
                    .'<p>文章表通过 <strong>user_id</strong> 关联作者，通过 <strong>category_id</strong> 关联分类，并用 status 与 published_at 两个字段共同表达「是否已经对外发布」。这样做的好处是：草稿箱、定时发布、下线文章都可以用同一套逻辑处理。</p>'
                    .'<p>查询已发布文章时，统一使用 <code>published</code> 作用域，避免每个控制器各写一遍 where 条件。</p>',
                'days' => 1,
            ],
            [
                'category' => 'tech',
                'slug' => 'why-use-slug',
                'title' => '为什么要给文章加上 slug 而不是直接用 ID',
                'excerpt' => '更友好的 URL 既能提升可读性，也有利于搜索引擎收录。',
                'content' => '<p>URL 里出现 <code>/posts/42</code> 这样的数字，读者无法从地址判断内容主题。</p>'
                    .'<p>改成 <code>/posts/laravel-blog-slug</code> 之后，链接本身携带语义信息，分享出去也更容易被点击。</p>'
                    .'<blockquote><p>生成 slug 时需要注意唯一性：同名文章要自动追加序号后缀。</p></blockquote>',
                'days' => 3,
            ],
            [
                'category' => 'design',
                'slug' => 'admin-ui-typography',
                'title' => '后台管理界面的一点排版心得',
                'excerpt' => '信息密度与呼吸感之间，需要找到一个平衡点。',
                'content' => '<p>后台界面和前台不一样，用户来这里是为了高效完成任务。</p>'
                    .'<ul><li>侧边栏负责导航，主区域负责数据；</li><li>卡片式统计放在最上方，打开就能看到全局；</li><li>表格行高不要太小，操作按钮保持右对齐。</li></ul>'
                    .'<p>习惯一旦形成，就很难再改。</p>',
                'days' => 5,
            ],
            [
                'category' => 'life',
                'slug' => 'half-year-of-writing',
                'title' => '坚持写作半年之后',
                'excerpt' => '写作最大的收益，是逼着自己把模糊的想法说清楚。',
                'content' => '<p>开始写博客的时候，我以为最难的是找选题。</p>'
                    .'<p>真正写下来才发现，最难的是把脑子里那些含糊的直觉，整理成别人能读懂的句子。这个过程本身就很有价值。</p>',
                'days' => 8,
            ],
            [
                'category' => 'life',
                'slug' => 'weekend-walk',
                'title' => '周末的一次短途散步',
                'excerpt' => '不带目的地出门，反而更容易看见平时忽略的东西。',
                'content' => '<p>沿着河边走了两个小时，没有开导航。</p>'
                    .'<p>回来之后只记得三件事：树影、河面反光，以及一家很好吃的面包店。</p>'
                    .'<p>记录下来，就算是给这一周画了句号。</p>',
                'days' => 12,
            ],
            [
                'category' => 'tech',
                'slug' => 'laravel-tips-draft',
                'title' => '草稿：待整理的 Laravel 小技巧',
                'excerpt' => '这是一篇尚未发布的草稿，只有后台能看到。',
                'content' => '<p>记录一些零散的技巧，等积累够了再整理成正式文章。</p>',
                'days' => 0,
                'status' => 'draft',
            ],
        ];

        foreach ($posts as $item) {
            $category = Category::where('slug', $item['category'])->first();
            $status = $item['status'] ?? 'published';

            Post::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $admin->id,
                    'category_id' => $category?->id,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'status' => $status,
                    'published_at' => $status === 'published' ? now()->subDays($item['days']) : null,
                    'views' => $status === 'published' ? random_int(20, 480) : 0,
                ],
            );
        }
    }
}
