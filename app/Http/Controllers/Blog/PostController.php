<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Providers\AppServiceProvider;
use App\Services\SiteSettings;
use App\Support\HomeVerses;
use App\Support\HotHomePreview;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

class PostController extends Controller
{
    /**
     * 站点首页：个人门户（精选 + 最新预览），完整列表见 posts.index。
     */
    public function home(Request $request): View|RedirectResponse
    {
        if (filled($request->query('q')) || (int) $request->query('page', 1) > 1) {
            return redirect()->route('posts.index', array_filter([
                'q' => $request->query('q'),
                'page' => $request->query('page'),
            ]));
        }

        $categoryId = $request->integer('category') ?: null;

        if ($categoryId !== null) {
            $category = Category::find($categoryId);

            if ($category !== null) {
                return redirect()->route('categories.show', $category);
            }
        }

        $stats = AppServiceProvider::homeStats();

        $featured = Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->latest('published_at')
            ->first();

        $latestPosts = Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->when($featured !== null, fn ($query) => $query->whereKeyNot($featured->getKey()))
            ->latest('published_at')
            ->take(6)
            ->get();

        $hotPosts = Post::query()
            ->published()
            ->with('category')
            ->orderByDesc('views')
            ->latest('published_at')
            ->take(6)
            ->get(['id', 'title', 'slug', 'category_id', 'views']);

        return view('blog.home', [
            'featured' => $featured,
            'latestPosts' => $latestPosts,
            'categories' => Category::rootsWithCounts(),
            'hotPosts' => $hotPosts,
            'hotTags' => Tag::cloud(24),
            'stats' => $stats,
            'siteName' => SiteSettings::siteName(),
            'heroVerses' => HomeVerses::pick(6),
            'profile' => SiteSettings::profile(),
            'hasMusic' => AppServiceProvider::hasMusic(),
            'hotPreview' => HotHomePreview::snapshot(),
        ]);
    }

    /**
     * 文章栏目：分页列表、站内搜索；按分类筛选请走各分类独立页。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $stats = AppServiceProvider::homeStats();
        $filtered = $search !== '';

        $featured = $filtered ? null : Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->latest('published_at')
            ->first();

        $posts = Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->search($search)
            ->when($featured !== null, fn ($query) => $query->whereKeyNot($featured->getKey()))
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();

        $hotPosts = Post::query()
            ->published()
            ->with('category')
            ->orderByDesc('views')
            ->latest('published_at')
            ->take(5)
            ->get(['id', 'title', 'slug', 'category_id', 'views']);

        return view('blog.articles', [
            'posts' => $posts,
            'featured' => $featured,
            'totalCount' => $featured !== null && $search === '' ? $stats['posts'] : $posts->total(),
            'categories' => Category::rootsWithCounts(),
            'search' => $search,
            'hotPosts' => $hotPosts,
            'hotTags' => Tag::cloud(20),
            'stats' => $stats,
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
