<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Providers\AppServiceProvider;
use App\Services\SiteSettings;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    /**
     * 单页详情。
     */
    public function show(Page $page): View
    {
        abort_unless($page->isPublished(), 404);

        $pages = Page::query()->published()->ordered()->get();
        $recentPosts = Post::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->take(5)
            ->get(['id', 'title', 'slug', 'published_at', 'category_id']);

        if ($page->slug === 'about') {
            $catalog = config('tools.catalog', []);

            return view('blog.about', [
                'page' => $page,
                'pages' => $pages,
                'recentPosts' => $recentPosts,
                'profile' => SiteSettings::profile(),
                'siteName' => SiteSettings::siteName(),
                'slogan' => SiteSettings::slogan(),
                'stats' => AppServiceProvider::homeStats(),
                'toolCount' => count($catalog),
                'toolGroupCount' => count(config('tools.groups', [])),
                'hasMusic' => AppServiceProvider::hasMusic(),
            ]);
        }

        return view('blog.page', [
            'page' => $page,
            'pages' => $pages,
            'recentPosts' => $recentPosts,
        ]);
    }

    /**
     * 「关于」页：固定指向别名为 about 的单页，由后台维护内容。
     */
    public function about(): View
    {
        $page = Page::query()->published()->where('slug', 'about')->first();

        abort_if($page === null, 404, '关于页面尚未创建，请在后台「单页管理」中添加别名为 about 的单页。');

        return $this->show($page);
    }
}
