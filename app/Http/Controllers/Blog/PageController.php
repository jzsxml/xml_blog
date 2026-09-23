<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    /**
     * 单页详情。
     */
    public function show(Page $page): View
    {
        dd('1111111111111111');
        abort_unless($page->isPublished(), 404);

        return view('blog.page', [
            'page' => $page,
            'pages' => Page::query()->published()->ordered()->get(),
            'recentPosts' => Post::query()
                ->published()
                ->with('category')
                ->latest('published_at')
                ->take(5)
                ->get(),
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
