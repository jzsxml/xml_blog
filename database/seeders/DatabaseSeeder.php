<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\Bookmark;
use App\Models\Category;
use App\Models\HotItem;
use App\Models\HotPlatform;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use App\Models\Tag;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use ZipArchive;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 不再使用 admin@example.com / password 这类默认弱口令：
        // 优先读取 .env 的 ADMIN_INITIAL_PASSWORD，未配置时生成随机密码并打印到控制台。
        $adminPassword = (string) env('ADMIN_INITIAL_PASSWORD', '');
        $generatedPassword = $adminPassword === '';

        if ($generatedPassword) {
            $adminPassword = Str::password(16);
        }

        $admin = User::updateOrCreate(
            ['email' => (string) env('ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => '站长',
                'password' => Hash::make($adminPassword),
            ],
        );

        if ($generatedPassword) {
            $this->command?->warn('已生成随机管理员密码：'.$adminPassword);
            $this->command?->warn('请登录后台后立即修改，或在 .env 设置 ADMIN_INITIAL_PASSWORD 后重新执行。');
        }

        // 多级分类：父级需要排在其子级之前
        $categories = [
            ['name' => '技术分享', 'slug' => 'tech', 'parent' => null, 'description' => '框架、工具与工程实践的心得记录。'],
            ['name' => '技术分析', 'slug' => 'tech-analysis', 'parent' => 'tech', 'description' => '漏洞复盘、基础设施安全与运维处置的深度拆解。'],
            ['name' => '后端开发', 'slug' => 'backend', 'parent' => 'tech', 'description' => '服务端语言、框架与数据库相关。'],
            ['name' => '前端开发', 'slug' => 'frontend', 'parent' => 'tech', 'description' => '浏览器、样式与交互实现。'],
            ['name' => 'Laravel', 'slug' => 'laravel', 'parent' => 'backend', 'description' => 'Laravel 框架使用与源码笔记。'],
            ['name' => '数据库', 'slug' => 'database', 'parent' => 'backend', 'description' => 'SQL、索引与数据建模。'],
            ['name' => 'Redis', 'slug' => 'redis', 'parent' => 'backend', 'description' => '缓存结构、键设计与高可用实践。'],
            ['name' => 'Git', 'slug' => 'git', 'parent' => 'tech', 'description' => '分支模型、合并策略与版本管理。'],
            ['name' => 'Vue', 'slug' => 'vue', 'parent' => 'frontend', 'description' => 'Vue 3 组合式 API 与渲染性能。'],
            ['name' => 'React', 'slug' => 'react', 'parent' => 'frontend', 'description' => 'Hooks、状态与重渲染优化。'],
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
                    .'<p>如需删除与访问相关的记录，可通过「关于我们」页面告知。</p>',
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

        // 「关于本站」的正文依赖在线工具配置，单独放在 AboutPageSeeder 里维护
        $this->call(AboutPageSeeder::class);

        // 10 篇技术文章（Laravel / ThinkPHP / 前端），按 slug 幂等写入
        $this->call(TechPostSeeder::class);

        // Laravel Artisan 命令速查（一篇长文），同样按 slug 幂等写入
        $this->call(LaravelCommandPostSeeder::class);

        // PDF 电子书资源：文件缺失时自动跳过，不会写出下载 404 的记录
        $this->call(BookResourceSeeder::class);

        // 安全应急类文章（PHP2SHELL 等），同样按 slug 幂等写入
        $this->call(SecurityPostSeeder::class);

        // Java 安全应急（CVE-2026-91403：解读 + 处置手册两篇）
        $this->call(JavaSecurityPostSeeder::class);

        // 「联系我们」的内容已合并进「关于我们」，这里清理历史数据，避免导航里残留入口
        Page::where('slug', 'contact')->delete();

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
                'content' => "小茉莉知识学习站（apixml.top）：记录学习笔记，分享实用在线工具与资源。\n内容持续更新，欢迎常来逛逛。",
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

        $this->seedResources();
        $this->seedBookmarks();
        $this->seedVisits();
        $this->seedHotPlatforms();
    }

    /**
     * 热榜演示数据：平台 + 各平台榜单条目（均为模拟内容，可重复执行）。
     *
     * 真实数据由后续单独开发的采集程序写入，这里只用于把前后台结构跑通。
     */
    protected function seedHotPlatforms(): void
    {
        $platforms = [
            [
                'name' => '百度热榜',
                'slug' => 'baidu',
                'icon' => '百',
                'color' => 'from-blue-500 to-indigo-500',
                'source_url' => 'https://top.baidu.com/board?tab=realtime',
                'description' => '实时热搜榜，覆盖社会、科技与生活话题。',
                'search' => 'https://www.baidu.com/s?wd=%s',
                'titles' => [
                    '多地迎来今年首场降雪|气温骤降，出行注意保暖防滑',
                    '国产大模型发布新版本 支持超长上下文',
                    '秋季流感预防指南发布',
                    '高铁新线路开通运营',
                    '年轻人开始流行周末短途骑行|城市周边两小时车程内最受欢迎',
                    '新版城市交通规划公开征求意见',
                    '家用服务机器人出货量创新高',
                    '北方多地开始暖气试运行',
                    '国产动画电影票房突破十亿',
                    '高校开设人工智能通识课程',
                    '新能源汽车充电桩数量再创新高',
                    '冬季用电高峰保供措施公布',
                ],
            ],
            [
                'name' => '知乎热榜',
                'slug' => 'zhihu',
                'icon' => '知',
                'color' => 'from-sky-500 to-cyan-500',
                'source_url' => 'https://www.zhihu.com/hot',
                'description' => '以讨论与观点为主的热门问题。',
                'search' => 'https://www.zhihu.com/search?q=%s',
                'titles' => [
                    '为什么越来越多年轻人选择租房结婚|关于生活成本的讨论',
                    '程序员转行还来得及吗',
                    '如何评价新一代国产操作系统',
                    '长期熬夜对身体的真实影响有哪些',
                    '为什么很多人开始用电子书代替纸质书',
                    '怎样的健身计划更容易坚持下去',
                    '远程办公三年后的真实感受',
                    '如何给父母挑选合适的智能手机',
                    '学一门乐器最好的年龄是几岁',
                    '为什么地铁里很少有人说话',
                    '怎样判断一份工作是否值得长期做',
                    '独居生活如何安排一日三餐|一个人也要好好吃饭',
                ],
            ],
            [
                'name' => '抖音热榜',
                'slug' => 'douyin',
                'icon' => '抖',
                'color' => 'from-fuchsia-500 to-pink-500',
                'source_url' => 'https://www.douyin.com/hot',
                'description' => '短视频平台的热门话题与挑战。',
                'search' => 'https://www.douyin.com/search/%s',
                'titles' => [
                    '秋天的第一杯奶茶',
                    '这只猫的睡姿太可爱了',
                    '用手机拍出电影感的五个技巧|构图与运镜的入门思路',
                    '路边摊的烟火气',
                    '一分钟学会的家常菜',
                    '露营看日出的正确打开方式',
                    '爷爷的手写菜谱',
                    '健身房新手常见误区',
                    '城市夜景延时摄影',
                    '宠物医院里的暖心瞬间',
                    '手作陶瓷的全过程',
                    '周末去山里捡秋',
                ],
            ],
            [
                'name' => 'B站热榜',
                'slug' => 'bilibili',
                'icon' => 'B',
                'color' => 'from-rose-500 to-orange-500',
                'source_url' => 'https://www.bilibili.com/v/popular/rank/all',
                'description' => '综合热门视频排行，技术、生活与娱乐并重。',
                'search' => 'https://search.bilibili.com/all?keyword=%s',
                'titles' => [
                    '用代码画一只会动的猫|前端动画入门案例',
                    '从零实现一个迷你数据库',
                    '三分钟看懂前端构建工具',
                    '老式相机修复全过程',
                    '一个人住的一周食谱',
                    '拆解一台十年前的笔记本',
                    '用开源硬件做个桌面时钟',
                    '纪录片：城市里的夜班工作者',
                    '手绘动画的制作流程',
                    '编程语言的十年变迁',
                    '我的桌面改造记录',
                    '学吉他第一个月的练习曲',
                ],
            ],
            [
                'name' => '微博热搜',
                'slug' => 'weibo',
                'icon' => '微',
                'color' => 'from-amber-500 to-orange-500',
                'source_url' => 'https://s.weibo.com/top/summary',
                'description' => '社会与娱乐话题的实时热搜。',
                'search' => 'https://s.weibo.com/weibo?q=%s',
                'titles' => [
                    '新剧开播收视第一',
                    '演唱会门票一分钟售空',
                    '冬季穿搭指南',
                    '电影续集宣布定档',
                    '图书馆延长开放时间',
                    '高校食堂推出深夜窗口',
                    '马拉松赛事报名开启',
                    '城市公园新增夜跑跑道',
                    '音乐节阵容公布',
                    '老字号推出联名新品',
                    '宠物友好商场越来越多',
                    '冬日限定甜品上市',
                ],
            ],
        ];

        $labels = ['热', '沸', '新', '荐'];

        foreach ($platforms as $index => $data) {
            $syncedAt = now()->subMinutes(random_int(2, 90));

            $platform = HotPlatform::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'icon' => $data['icon'],
                    'color' => $data['color'],
                    'source_url' => $data['source_url'],
                    'description' => $data['description'],
                    'is_enabled' => true,
                    'sort_order' => $index + 1,
                    'synced_at' => $syncedAt,
                ],
            );

            // 演示数据重建，保证重复执行不会无限堆积
            $platform->items()->delete();

            foreach ($data['titles'] as $rank => $title) {
                [$text, $summary] = array_pad(explode('|', $title, 2), 2, null);

                HotItem::create([
                    'platform_id' => $platform->id,
                    'rank' => $rank + 1,
                    'title' => $text,
                    'url' => sprintf($data['search'], urlencode($text)),
                    'hot_value' => number_format(random_int(1200, 8600) / 10, 1).' 万',
                    'label' => $rank < 3 ? $labels[$rank % count($labels)] : (random_int(0, 3) === 0 ? '新' : null),
                    'description' => $summary,
                    'external_id' => $data['slug'].'-'.($rank + 1),
                    'fetched_at' => $syncedAt,
                ]);
            }
        }
    }

    /**
     * 生成演示访客记录：仅当表中还没有数据时写入，避免与真实访问记录混在一起。
     */
    protected function seedVisits(): void
    {
        if (Visit::query()->exists()) {
            return;
        }

        $sources = [
            ['ip' => '114.114.114.114', 'country' => '中国', 'province' => '江苏省', 'city' => '南京市', 'isp' => '电信'],
            ['ip' => '223.5.5.5', 'country' => '中国', 'province' => '浙江省', 'city' => '杭州市', 'isp' => '阿里云'],
            ['ip' => '119.29.29.29', 'country' => '中国', 'province' => '广东省', 'city' => '深圳市', 'isp' => '腾讯'],
            ['ip' => '8.8.8.8', 'country' => '美国', 'province' => null, 'city' => null, 'isp' => 'Google LLC'],
            ['ip' => '203.0.113.10', 'country' => '日本', 'province' => '东京都', 'city' => '东京', 'isp' => 'NTT'],
            ['ip' => '127.0.0.1', 'country' => null, 'province' => null, 'city' => null, 'isp' => null, 'scope' => '回环地址'],
        ];

        $paths = ['/', '/tools', '/resources', '/bookmarks', '/posts/laravel-blog-data-model', '/categories/tech', '/p/about'];

        $agents = [
            'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1',
            'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/127.0.0.0 Safari/537.36 Edg/127.0.0.0',
            'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        ];

        for ($index = 0; $index < 60; $index++) {
            $source = $sources[array_rand($sources)];
            $agent = $agents[array_rand($agents)];

            Visit::create([
                'ip' => $source['ip'],
                'scope' => $source['scope'] ?? '公网地址',
                'country' => $source['country'],
                'province' => $source['province'],
                'city' => $source['city'],
                'isp' => $source['isp'],
                'path' => $paths[array_rand($paths)],
                'referer' => random_int(0, 2) === 0 ? 'https://www.google.com/' : null,
                'user_agent' => $agent,
                'is_bot' => Visit::isBotAgent($agent),
                'visited_at' => now()->subMinutes(random_int(5, 60 * 24 * 6)),
            ]);
        }
    }

    /**
     * 生成演示收藏夹数据（按网址幂等）。
     */
    protected function seedBookmarks(): void
    {
        $bookmarks = [
            [
                'title' => 'Laravel 官方文档',
                'url' => 'https://laravel.com/docs',
                'description' => '框架官方文档，覆盖路由、Eloquent、队列、测试等全部主题，写到哪查到哪。',
                'tags' => 'Laravel, 文档',
                'sort_order' => 1,
            ],
            [
                'title' => 'Laravel 中文社区',
                'url' => 'https://learnku.com/laravel',
                'description' => '中文教程、问答与实践分享，排错时经常能搜到对应的讨论。',
                'tags' => 'Laravel, 社区',
                'sort_order' => 2,
            ],
            [
                'title' => 'Tailwind CSS 文档',
                'url' => 'https://tailwindcss.com/docs',
                'description' => '按功能分类的原子类速查，配合搜索可以快速找到需要的类名。',
                'tags' => '前端, 文档',
                'sort_order' => 3,
            ],
            [
                'title' => 'MDN Web 文档',
                'url' => 'https://developer.mozilla.org/zh-CN/',
                'description' => 'HTML、CSS、JavaScript 与浏览器 API 的权威参考。',
                'tags' => '前端, 文档',
                'sort_order' => 4,
            ],
            [
                'title' => 'Vite 官方文档',
                'url' => 'https://vite.dev/guide/',
                'description' => '构建工具的使用说明与配置项，本项目前端资源即由 Vite 打包。',
                'tags' => '前端, 构建工具',
                'sort_order' => 5,
            ],
            [
                'title' => 'Can I use',
                'url' => 'https://caniuse.com',
                'description' => '查询各浏览器对 CSS、JS 特性的支持情况，决定要不要加兼容处理。',
                'tags' => '前端, 兼容性',
                'sort_order' => 6,
            ],
            [
                'title' => 'GitHub',
                'url' => 'https://github.com',
                'description' => '代码托管与开源项目大本营，也是找现成实现的常用入口。',
                'tags' => '开发工具',
                'sort_order' => 7,
            ],
            [
                'title' => 'Packagist',
                'url' => 'https://packagist.org',
                'description' => 'Composer 包的官方仓库，装依赖前先来确认包名与版本。',
                'tags' => 'PHP, 开发工具',
                'sort_order' => 8,
            ],
        ];

        foreach ($bookmarks as $item) {
            $bookmark = Bookmark::updateOrCreate(
                ['url' => $item['url']],
                [
                    'title' => $item['title'],
                    'description' => $item['description'],
                    'status' => 'published',
                    'sort_order' => $item['sort_order'],
                ],
            );

            $bookmark->tags()->sync(Tag::resolveIds($item['tags'] ?? null));
        }
    }

    /**
     * 生成演示资源文件（TXT / JSON / ZIP / PDF）并写入记录。
     */
    protected function seedResources(): void
    {
        $directory = storage_path('app/private/resources');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $readme = "小茉莉知识学习站 · 演示资源说明\n\n"
            ."1. 内容管理：文章、多级分类、标签、单页、区块（广告位）\n"
            ."2. 在线工具：/tools，含 JSON、二维码、代码压缩、加密编码、拼音、简繁、金额、IP 查询等\n"
            ."3. 资源下载：/resources，即本文件所在页面\n";

        $config = json_encode([
            'app' => ['name' => 'Laravel Blog Demo', 'url' => 'http://localhost:8000'],
            'database' => ['connection' => 'sqlite', 'database' => 'database/database.sqlite'],
            'tools' => ['max_length' => 3000, 'throttle' => '60/min'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";

        file_put_contents($directory.'/demo-readme.txt', $readme);
        file_put_contents($directory.'/demo-config.json', $config);

        $zipPath = $directory.'/demo-package.zip';
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $zip->addFromString('readme.txt', $readme);
            $zip->addFromString('config.json', $config);
            $zip->close();
        }

        $pdfPath = $directory.'/demo-guide.pdf';
        file_put_contents($pdfPath, $this->buildDemoPdf());

        $resources = [
            [
                'slug' => 'demo-readme',
                'title' => '站点使用说明（TXT）',
                'description' => '本站的功能清单与使用说明，纯文本格式，便于快速了解站点内容。',
                'content' => '<p>这份说明记录了本站的功能分布，方便第一次访问的同学快速上手。</p>'
                    .'<ul><li>前台：文章列表、分类与标签、单页、在线工具、资源下载；</li>'
                    .'<li>管理：文章、分类、标签、单页、区块、资源等内容维护；</li></ul>',
                'file' => $directory.'/demo-readme.txt',
                'tags' => '使用说明, 文本',
                'sort_order' => 1,
            ],
            [
                'slug' => 'demo-config',
                'title' => '示例配置（JSON）',
                'description' => '包含应用、数据库与在线工具接口的示例配置片段，可直接参考修改。',
                'content' => '<p>示例配置展示了应用、数据库与在线工具接口三部分的常见字段，可对照自己的 <code>.env</code> 进行调整。</p>',
                'file' => $directory.'/demo-config.json',
                'tags' => '配置, JSON',
                'sort_order' => 2,
            ],
            [
                'slug' => 'demo-package',
                'title' => '示例资源包（ZIP）',
                'description' => '把说明与配置打包在一起的示例压缩包，用于演示压缩包类型的资源。',
                'content' => '<p>压缩包内包含说明文档与配置示例，用于演示「压缩包」类型资源的展示效果。</p>'
                    .'<blockquote><p>本站直链资源存放在非公开目录，下载时会以附件形式下发。</p></blockquote>',
                'file' => $zipPath,
                'tags' => '压缩包, 演示',
                'sort_order' => 3,
            ],
            [
                'slug' => 'demo-guide',
                'title' => '部署指南（PDF）',
                'description' => '从安装依赖到启动服务的部署步骤说明，演示 PDF 类型资源。',
                'content' => '<p>部署指南覆盖了从依赖安装到启动服务的完整流程：</p>'
                    .'<ol><li>安装依赖：<code>composer install</code> 与 <code>npm install</code>；</li>'
                    .'<li>初始化：复制环境文件、生成密钥、执行迁移与填充；</li>'
                    .'<li>构建前端资源：<code>npm run build</code>；</li>'
                    .'<li>启动服务：<code>php artisan serve</code>。</li></ol>',
                'file' => $pdfPath,
                'tags' => 'PDF, 部署',
                'sort_order' => 4,
            ],
            [
                'slug' => 'demo-netdisk-baidu',
                'title' => '演示大文件包（百度网盘）',
                'description' => '大文件示例：不占用服务器空间与上传时间，直接填写网盘分享地址。',
                'content' => '<p>这是一条<strong>网盘来源</strong>的演示资源，用于说明大文件的处理方式。</p>'
                    .'<ul><li>素材类、软件安装包等动辄数 GB 的文件，不适合在后台直接上传；</li>'
                    .'<li>在「资源管理」中把来源切换为「网盘链接」，填写分享地址与提取码即可；</li>'
                    .'<li>前台详情页会展示网盘名称、提取码与注意事项，并统计获取次数。</li></ul>'
                    .'<p>下面的信息均为演示数据，点击后会跳转到示例地址。</p>',
                'source_type' => 'netdisk',
                'netdisk_provider' => 'baidu',
                'netdisk_url' => 'https://pan.baidu.com/s/1demoBlogResource',
                'netdisk_code' => 'blog',
                'netdisk_tip' => '压缩包解压密码：blog2026',
                'size_label' => '2.4 GB',
                'tags' => '网盘, 大文件',
                'sort_order' => 5,
            ],
            [
                'slug' => 'demo-netdisk-quark',
                'title' => '演示安装程序（夸克网盘）',
                'description' => '免提取码的网盘资源示例，演示不同网盘在列表与详情页的展示效果。',
                'content' => '<p>不同网盘的分享规则不同，有的需要提取码，有的不需要。</p>'
                    .'<p>未填写提取码时，详情页会显示「无需提取码」，并在跳转前记录一次获取次数。</p>',
                'source_type' => 'netdisk',
                'netdisk_provider' => 'quark',
                'netdisk_url' => 'https://pan.quark.cn/s/demo-installer',
                'size_label' => '860 MB',
                'tags' => '网盘, 安装包',
                'sort_order' => 6,
            ],
        ];

        foreach ($resources as $item) {
            $sourceType = $item['source_type'] ?? 'file';

            $attributes = [
                'title' => $item['title'],
                'description' => $item['description'],
                'content' => $item['content'] ?? null,
                'source_type' => $sourceType,
                'status' => 'published',
                'sort_order' => $item['sort_order'],
            ];

            if ($sourceType === 'netdisk') {
                $attributes += [
                    'netdisk_provider' => $item['netdisk_provider'],
                    'netdisk_url' => $item['netdisk_url'],
                    'netdisk_code' => $item['netdisk_code'] ?? null,
                    'netdisk_tip' => $item['netdisk_tip'] ?? null,
                    'size_label' => $item['size_label'] ?? null,
                    'file_path' => null,
                    'original_name' => null,
                    'file_size' => 0,
                    'mime_type' => null,
                    'extension' => null,
                ];
            } else {
                $attributes += [
                    'file_path' => 'resources/'.basename($item['file']),
                    'original_name' => basename($item['file']),
                    'file_size' => (int) filesize($item['file']),
                    'mime_type' => mime_content_type($item['file']) ?: 'application/octet-stream',
                    'extension' => strtolower(pathinfo($item['file'], PATHINFO_EXTENSION)),
                    'size_label' => null,
                    'netdisk_provider' => null,
                    'netdisk_url' => null,
                    'netdisk_code' => null,
                    'netdisk_tip' => null,
                ];
            }

            $resource = Resource::updateOrCreate(['slug' => $item['slug']], $attributes);
            $resource->tags()->sync(Tag::resolveIds($item['tags'] ?? null));
        }
    }

    /**
     * 生成一个最小但结构合法的 PDF（含 xref 表），用于演示 PDF 资源下载。
     */
    protected function buildDemoPdf(): string
    {
        $lines = [
            'Laravel Blog Demo - Deployment Guide',
            '',
            '1. composer install',
            '2. cp .env.example .env && php artisan key:generate',
            '3. php artisan migrate --seed',
            '4. npm install && npm run build',
            '5. php artisan serve',
        ];

        $stream = "BT /F1 14 Tf 60 780 Td 22 TL\n";

        foreach ($lines as $line) {
            $stream .= '('.$this->escapePdfText($line).") Tj T*\n";
        }

        $stream .= 'ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $body) {
            $offsets[$index + 1] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $size = count($objects) + 1;
        $pdf .= "xref\n0 {$size}\n0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $pdf."trailer\n<< /Size {$size} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";
    }

    protected function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
