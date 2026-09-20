<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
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

        // 多级分类：父级需要排在其子级之前
        $categories = [
            ['name' => '技术分享', 'slug' => 'tech', 'parent' => null, 'description' => '框架、工具与工程实践的心得记录。'],
            ['name' => '后端开发', 'slug' => 'backend', 'parent' => 'tech', 'description' => '服务端语言、框架与数据库相关。'],
            ['name' => '前端开发', 'slug' => 'frontend', 'parent' => 'tech', 'description' => '浏览器、样式与交互实现。'],
            ['name' => 'Laravel', 'slug' => 'laravel', 'parent' => 'backend', 'description' => 'Laravel 框架使用与源码笔记。'],
            ['name' => '数据库', 'slug' => 'database', 'parent' => 'backend', 'description' => 'SQL、索引与数据建模。'],
            ['name' => '生活随笔', 'slug' => 'life', 'parent' => null, 'description' => '关于日常、阅读与思考的碎碎念。'],
            ['name' => '读书笔记', 'slug' => 'reading', 'parent' => 'life', 'description' => '读过的书与留下的想法。'],
            ['name' => '产品设计', 'slug' => 'design', 'parent' => null, 'description' => '交互与视觉设计相关的笔记。'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'parent_id' => $category['parent'] === null
                        ? null
                        : Category::where('slug', $category['parent'])->value('id'),
                ],
            );
        }

        // 文章 → 所属分类（演示多级分类）与标签
        $postMeta = [
            'laravel-blog-data-model' => ['category' => 'laravel', 'tags' => 'Laravel, Eloquent, 数据库设计'],
            'why-use-slug' => ['category' => 'backend', 'tags' => 'SEO, URL 设计'],
            'admin-ui-typography' => ['category' => 'design', 'tags' => '后台设计, 用户体验'],
            'half-year-of-writing' => ['category' => 'reading', 'tags' => '写作, 复盘'],
            'weekend-walk' => ['category' => 'life', 'tags' => '生活记录'],
            'laravel-tips-draft' => ['category' => 'laravel', 'tags' => 'Laravel, 草稿'],
        ];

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
            $meta = $postMeta[$item['slug']] ?? null;
            $category = Category::where('slug', $meta['category'] ?? $item['category'])->first();
            $status = $item['status'] ?? 'published';

            $post = Post::updateOrCreate(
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

            if ($meta !== null && ! empty($meta['tags'])) {
                $post->tags()->sync(Tag::resolveIds($meta['tags']));
            }
        }

        $pages = [
            [
                'slug' => 'about',
                'title' => '关于我们',
                'description' => '了解这个博客的技术栈、包含的功能与演示账号。',
                'sort_order' => 1,
                'show_in_nav' => true,
                'content' => '<p>这是一个使用 Laravel 框架搭建的简单博客示例，包含前台展示与后台管理两部分。<br>本站所有正文内容都可以在后台维护，包括现在看到的这个页面。</p>'
                    .'<h2>包含哪些功能</h2>'
                    .'<ul>'
                    .'<li>前台：文章列表、关键词搜索、分类筛选、文章详情与相关推荐、单页展示、在线工具；</li>'
                    .'<li>后台：登录鉴权、数据概览、文章管理、分类管理、单页管理（富文本编辑）；</li>'
                    .'<li>在线工具：<a href="/tools">共 11 个</a>，含 JSON 转换、二维码、代码压缩格式化、加密编码、汉字拼音、简繁转换、金额大写等。</li>'
                    .'</ul>'
                    .'<h2>技术栈</h2>'
                    .'<ul>'
                    .'<li>后端：Laravel 13 + SQLite（可切换 MySQL）</li>'
                    .'<li>前端：Blade + Tailwind CSS 4 + Vite</li>'
                    .'<li>服务端工具：overtrue/pinyin、overtrue/php-opencc</li>'
                    .'</ul>'
                    .'<p>演示账号：<strong>admin@example.com</strong> / <strong>password</strong>，后台入口为 <code>/admin</code>。</p>',
            ],
            [
                'slug' => 'contact',
                'title' => '联系我们',
                'description' => '内容建议、技术交流与商务合作的联系方式。',
                'sort_order' => 2,
                'show_in_nav' => true,
                'content' => '<p>如果你对内容有任何建议，或者想交流技术，欢迎通过下面的方式联系。</p>'
                    .'<ul>'
                    .'<li>邮箱：<strong>hello@example.com</strong></li>'
                    .'<li>GitHub：github.com/example</li>'
                    .'<li>留言：可在后台管理中查看读者反馈（示例站点暂未开启评论）</li>'
                    .'</ul>'
                    .'<blockquote><p>这个页面同样可以在后台「单页管理」中随时修改，并支持勾选是否显示在导航中。</p></blockquote>',
            ],
            [
                'slug' => 'privacy',
                'title' => '隐私说明',
                'description' => '本站如何收集与处理数据。',
                'sort_order' => 3,
                'show_in_nav' => false,
                'content' => '<p>本站仅在必要范围内收集信息，用于排查问题与统计访问情况，不会出售或向第三方共享你的数据。</p>'
                    .'<ul>'
                    .'<li>在线工具中多数转换在浏览器本地完成，输入内容不会上传；</li>'
                    .'<li>汉字拼音、简繁转换与金额大写由本站服务端接口处理，输入内容仅用于本次转换，不做持久化存储；</li>'
                    .'<li>服务端接口限流 60 次/分钟，用于防止滥用。</li>'
                    .'</ul>'
                    .'<p>如需删除与访问相关的记录，可通过「联系我们」页面告知。</p>',
            ],
        ];

        foreach ($pages as $item) {
            Page::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'content' => $item['content'],
                    'status' => 'published',
                    'show_in_nav' => $item['show_in_nav'],
                    'sort_order' => $item['sort_order'],
                ],
            );
        }

        $blocks = [
            [
                'slug' => 'post-bottom-ad',
                'name' => '文章底部广告位',
                'type' => 'html',
                'position' => 'post_bottom',
                'is_enabled' => true,
                'sort_order' => 1,
                'description' => '示例广告位，替换内容即可投放',
                'content' => '<div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-6 text-center">'
                    .'<p class="text-[11px] font-semibold uppercase tracking-widest text-slate-400">Advertisement</p>'
                    .'<p class="mt-2 text-sm text-slate-500">这里是「文章底部」广告位，在后台「区块管理」中替换为你的广告代码即可。</p>'
                    .'</div>',
            ],
            [
                'slug' => 'post-sidebar-ad',
                'name' => '文章侧栏广告位',
                'type' => 'html',
                'position' => 'post_sidebar',
                'is_enabled' => false,
                'sort_order' => 2,
                'description' => '默认停用，用于演示启用 / 停用效果',
                'content' => '<div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-6 text-center">'
                    .'<p class="text-[11px] font-semibold uppercase tracking-widest text-slate-400">Advertisement</p>'
                    .'<p class="mt-2 text-xs text-slate-500">「文章侧栏」广告位（示例区块，默认停用），启用后会出现在文章右侧栏。</p>'
                    .'</div>',
            ],
            [
                'slug' => 'footer-notice',
                'name' => '页脚公告',
                'type' => 'text',
                'position' => 'site_footer',
                'is_enabled' => true,
                'sort_order' => 1,
                'description' => '纯文本类型会自动转义',
                'content' => "本站为 Laravel 演示项目：文章、单页与广告位均由后台管理，欢迎参考实现思路。\n内容会随区块设置即时更新。",
            ],
        ];

        foreach ($blocks as $item) {
            Block::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'type' => $item['type'],
                    'position' => $item['position'],
                    'content' => $item['content'],
                    'description' => $item['description'],
                    'is_enabled' => $item['is_enabled'],
                    'sort_order' => $item['sort_order'],
                ],
            );
        }
    }
}
