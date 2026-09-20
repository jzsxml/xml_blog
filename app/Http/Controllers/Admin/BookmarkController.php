<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bookmark;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BookmarkController extends Controller
{
    /**
     * 收藏列表。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        return view('admin.bookmarks.index', [
            'bookmarks' => Bookmark::query()
                ->with('tags')
                ->search($search)
                ->ordered()
                ->paginate(15)
                ->withQueryString(),
            'search' => $search,
            'totalClicks' => (int) Bookmark::sum('clicks'),
        ]);
    }

    /**
     * 新增收藏表单。
     */
    public function create(): View
    {
        return view('admin.bookmarks.form', [
            'bookmark' => new Bookmark([
                'status' => 'published',
                'sort_order' => (int) Bookmark::query()->max('sort_order') + 1,
            ]),
            'tagNames' => Tag::nameList(),
        ]);
    }

    /**
     * 保存新收藏。
     */
    public function store(Request $request): RedirectResponse
    {
        $bookmark = Bookmark::create($this->validatedData($request));
        $bookmark->tags()->sync(Tag::resolveIds($request->input('tags')));

        return redirect()
            ->route('admin.bookmarks.index')
            ->with('success', "收藏《{$bookmark->title}》已添加。");
    }

    /**
     * 编辑收藏表单。
     */
    public function edit(Bookmark $bookmark): View
    {
        return view('admin.bookmarks.form', [
            'bookmark' => $bookmark->load('tags'),
            'tagNames' => Tag::nameList(),
        ]);
    }

    /**
     * 更新收藏。
     */
    public function update(Request $request, Bookmark $bookmark): RedirectResponse
    {
        $bookmark->update($this->validatedData($request));
        $bookmark->tags()->sync(Tag::resolveIds($request->input('tags')));

        return redirect()
            ->route('admin.bookmarks.index')
            ->with('success', "收藏《{$bookmark->title}》已更新。");
    }

    /**
     * 删除收藏。
     */
    public function destroy(Bookmark $bookmark): RedirectResponse
    {
        $title = $bookmark->title;
        $bookmark->delete();

        return redirect()
            ->route('admin.bookmarks.index')
            ->with('success', "收藏《{$title}》已删除。");
    }

    /**
     * 校验并整理收藏数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'url' => ['required', 'string', 'max:500', 'url'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:20'],
            'tags' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(array_keys(Bookmark::STATUSES))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'url.url' => '网址需要以 http:// 或 https:// 开头。',
        ], [
            'title' => '名称',
            'url' => '网址',
            'description' => '简介',
            'icon' => '图标',
            'tags' => '标签',
            'status' => '状态',
            'sort_order' => '排序',
        ]);

        unset($data['tags']);

        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
