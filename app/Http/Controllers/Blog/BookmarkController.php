<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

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
     * 外链中转：默认展示确认页，带 signed confirm 参数时才出站并记一次点击。
     */
    public function go(Request $request, Bookmark $bookmark): View|RedirectResponse
    {
        abort_unless($bookmark->isPublished(), 404);

        $url = $this->validatedOutboundUrl($bookmark);

        if ($request->boolean('confirm') && $request->hasValidSignature()) {
            $bookmark->increment('clicks');

            return redirect()->away($url);
        }

        return view('blog.bookmark-go', [
            'bookmark' => $bookmark,
            'targetUrl' => $url,
            'confirmUrl' => URL::signedRoute('bookmarks.go', [
                'bookmark' => $bookmark,
                'confirm' => 1,
            ]),
        ]);
    }

    protected function validatedOutboundUrl(Bookmark $bookmark): string
    {
        $url = trim((string) $bookmark->url);
        $scheme = parse_url($url, PHP_URL_SCHEME);

        abort_unless(in_array($scheme, ['http', 'https'], true), 404, '该收藏的链接地址无效。');

        return $url;
    }
}
