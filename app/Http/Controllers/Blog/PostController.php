<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Providers\AppServiceProvider;
use App\Services\SiteSettings;
use App\Support\HomeVerses;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class PostController extends Controller
{
    /**
     * 前台首页：左侧文章流 + 右侧栏（热门文章 / 分类统计 / 标签云）。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category') ?: null;
        $categoryIds = null;
        $activeCategory = null;

        if ($categoryId !== null) {
            $activeCategory = Category::find($categoryId);

            // 选中父分类时，同时展示其子分类下的文章；分类不存在时列表为空
            $categoryIds = $activeCategory?->descendantIds() ?? [];
        }

        $stats = AppServiceProvider::homeStats();

        // 有搜索词或分类筛选时不做精选：此时列表本身就是用户要看的内容，Hero 只留标识与搜索框
        $filtered = $search !== '' || $categoryId !== null;

        $featured = $filtered ? null : Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->latest('published_at')
            ->first();

        $posts = Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->search($search)
            ->when($categoryIds !== null, fn ($query) => $query->inCategories($categoryIds))
            ->when($featured !== null, fn ($query) => $query->whereKeyNot($featured->getKey()))
            ->latest('published_at')
            ->paginate(8)
            ->withQueryString();

        // 侧栏：热门文章按阅读量排序（阅读量相同则新的在前），只带分类，标签用不到；
        // 只取列表展示用到的字段，不拉正文 content，省内存
        $hotPosts = Post::query()
            ->published()
            ->with('category')
            ->orderByDesc('views')
            ->latest('published_at')
            ->take(6)
            // 路由是 posts/{post:slug}，必须带 slug，否则 route() 生成链接会缺参数
            ->get(['id', 'title', 'slug', 'category_id', 'views']);

        return view('blog.index', [
            'posts' => $posts,
            // Hero 上的精选文章（最新一篇）。只在未筛选时出现，并从下方列表里排除，避免同一篇显示两次；
            // 有搜索词或分类筛选时列表本身就是用户要的内容，Hero 只保留站点标识与搜索框。
            'featured' => $featured,
            // 列表标题右侧的篇数：默认态用缓存里的全站已发布数（此时列表已排除精选那篇），
            // 筛选态用分页器的 total
            'totalCount' => $featured !== null ? $stats['posts'] : $posts->total(),
            'categories' => Category::rootsWithCounts(),
            'activeCategory' => $categoryId,
            'activeCategoryName' => $activeCategory?->name,
            'search' => $search,
            'hotPosts' => $hotPosts,
            'hotTags' => Tag::cloud(24),
            'stats' => $stats,
            // 头部区块的站点名称：$site 只注入到布局视图，子视图里取不到，
            // 这里直接读配置（单请求内只解析一次，不会多查库）
            'siteName' => SiteSettings::siteName(),
            // 头部的打字机开场白：每次请求随机取几句（公有领域诗句 + 自撰短句），前端逐字打出
            'heroVerses' => HomeVerses::pick(6),
            'profile' => SiteSettings::profile(),
            'hasMusic' => AppServiceProvider::hasMusic(),
        ]);
    }

    /**
     * 文章详情页。
     */
    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->with(['category', 'author', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        // 阅读量：同一 IP 每小时只加一次，避免刷新 / 压测把 views 写爆。
        // 计数失败（SQLite 锁等待等）不影响页面，阅读量少一次比 500 页面划算。
        try {
            if (Cache::add('post-view:'.$post->getKey().':'.sha1((string) request()->ip()), 1, 3600)) {
                $post->increment('views');
            }
        } catch (Throwable) {
            // 统计失败忽略
        }

        // 布局 head 里的结构化数据需要文章信息，共享给布局视图使用
        view()->share('seoPost', $post);

        // 相关文章只展示标题与日期，不加载正文、也不联查分类，省内存
        $related = Post::query()
            ->published()
            ->whereKeyNot($post->getKey())
            ->when($post->category_id, fn ($query) => $query->where('category_id', $post->category_id))
            ->latest('published_at')
            ->take(3)
            // 同样需要 slug 供 route('posts.show', $item) 使用
            ->get(['id', 'title', 'slug', 'published_at']);

        return view('blog.show', [
            'post' => $post,
            'related' => $related,
            'categories' => Category::tree(),
            'tags' => Tag::cloud(20),
        ]);
    }
}
