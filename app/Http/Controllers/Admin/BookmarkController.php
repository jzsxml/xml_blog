<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesBulkIds;
use App\Http\Controllers\Controller;
use App\Support\SafeHttpUrl;
use App\Models\Bookmark;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BookmarkController extends Controller
{
    use ValidatesBulkIds;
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
     *
     * 列表页的搜索与翻页参数由删除表单原样带到这个请求上（见 bookmarks/index.blade.php），
     * 这里再原样带回列表页，避免删完一条就被弹回第一页、丢掉搜索结果。
     */
    public function destroy(Request $request, Bookmark $bookmark): RedirectResponse
    {
        $title = $bookmark->title;
        $bookmark->delete();

        return redirect()
            ->route('admin.bookmarks.index', $request->query())
            ->with('success', "收藏《{$title}》已删除。");
    }

    /**
     * 批量删除收藏。
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);

        // 显式清理标签关联，不依赖各数据库对级联删除的支持差异
        DB::table('bookmark_tag')->whereIn('bookmark_id', $ids)->delete();

        $deleted = Bookmark::query()->whereIn('id', $ids)->delete();

        return back()->with('success', "已删除 {$deleted} 条收藏。");
    }

    /**
     * 批量修改发布状态（发布 / 隐藏）。
     */
    public function updateStatus(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);

        $status = (string) $request->validate([
            'status' => ['required', Rule::in(array_keys(Bookmark::STATUSES))],
        ], [], ['status' => '状态'])['status'];

        $updated = Bookmark::query()->whereIn('id', $ids)->update(['status' => $status]);
        $label = Bookmark::STATUSES[$status];

        return back()->with('success', "已把 {$updated} 条收藏设为「{$label}」。");
    }

    /**
     * 取出勾选的收藏 ID：至少勾一条，并只保留真实存在的记录。
     *
     * @return list<int>
     */
    protected function selectedIds(Request $request): array
    {
        $ids = $request->validate(
            $this->bulkIdRules('收藏'),
            $this->bulkIdMessages('收藏'),
            ['ids' => '收藏'],
        )['ids'];

        return Bookmark::query()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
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
            'url' => ['required', 'string', 'max:500', 'url', SafeHttpUrl::validationRule()],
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
