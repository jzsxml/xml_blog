<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    /**
     * 收藏夹列表：搜索 + 标签筛选 + 分页。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $tagSlug = trim((string) $request->query('tag', ''));
        $activeTag = $tagSlug === '' ? null : Tag::where('slug', $tagSlug)->first();

        $bookmarks = Bookmark::query()
            ->published()
            ->with('tags')
            ->search($search)
            ->when($activeTag, fn ($query) => $query->withTag($activeTag))
            ->ordered()
            ->paginate(24)
            ->withQueryString();

        return view('blog.bookmarks', [
            'bookmarks' => $bookmarks,
            'search' => $search,
            'tags' => Tag::bookmarkCloud(),
            'activeTag' => $activeTag,
            'totalClicks' => (int) Bookmark::query()->published()->sum('clicks'),
        ]);
    }

    /**
     * 跳转外部链接，并记录一次点击。
     */
    public function go(Bookmark $bookmark): RedirectResponse
    {
        abort_unless($bookmark->isPublished(), 404);

        $scheme = parse_url((string) $bookmark->url, PHP_URL_SCHEME);

        abort_unless(in_array($scheme, ['http', 'https'], true), 404, '该收藏的链接地址无效。');

        $bookmark->increment('clicks');

        return redirect()->away($bookmark->url);
    }
}
