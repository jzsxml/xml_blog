<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HotItem;
use App\Models\HotPlatform;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HotItemController extends Controller
{
    /**
     * 榜单条目列表：按平台筛选 + 关键词搜索。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $platformId = $request->integer('platform') ?: null;

        return view('admin.hot-items.index', [
            'items' => HotItem::query()
                ->with('platform')
                ->when($platformId, fn ($query) => $query->where('platform_id', $platformId))
                ->search($search)
                ->ranked()
                ->paginate(20)
                ->withQueryString(),
            'search' => $search,
            'platformId' => $platformId,
            'platforms' => HotPlatform::query()->ordered()->get(),
        ]);
    }

    /**
     * 新增条目表单。
     */
    public function create(Request $request): View
    {
        $platformId = $request->integer('platform') ?: null;

        return view('admin.hot-items.form', [
            'item' => new HotItem([
                'platform_id' => $platformId,
                'rank' => (int) HotItem::query()->where('platform_id', $platformId)->max('rank') + 1,
            ]),
            'platforms' => HotPlatform::query()->ordered()->get(),
        ]);
    }

    /**
     * 保存新条目。
     */
    public function store(Request $request): RedirectResponse
    {
        $item = HotItem::create($this->validatedData($request));

        return redirect()
            ->route('admin.hot-items.index', ['platform' => $item->platform_id])
            ->with('success', "条目《{$item->title}》已添加。");
    }

    /**
     * 编辑条目表单。
     */
    public function edit(HotItem $hotItem): View
    {
        return view('admin.hot-items.form', [
            'item' => $hotItem,
            'platforms' => HotPlatform::query()->ordered()->get(),
        ]);
    }

    /**
     * 更新条目。
     */
    public function update(Request $request, HotItem $hotItem): RedirectResponse
    {
        $hotItem->update($this->validatedData($request));

        return redirect()
            ->route('admin.hot-items.index', ['platform' => $hotItem->platform_id])
            ->with('success', "条目《{$hotItem->title}》已更新。");
    }

    /**
     * 删除条目。
     */
    public function destroy(HotItem $hotItem): RedirectResponse
    {
        $title = $hotItem->title;
        $platformId = $hotItem->platform_id;
        $hotItem->delete();

        return redirect()
            ->route('admin.hot-items.index', ['platform' => $platformId])
            ->with('success', "条目《{$title}》已删除。");
    }

    /**
     * 校验并整理条目数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request): array
    {
        $data = $request->validate([
            'platform_id' => ['required', 'integer', 'exists:hot_platforms,id'],
            'rank' => ['required', 'integer', 'min:1', 'max:999'],
            'title' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:500', 'url'],
            'hot_value' => ['nullable', 'string', 'max:30'],
            'label' => ['nullable', 'string', Rule::in(array_keys(HotItem::LABELS))],
            'description' => ['nullable', 'string', 'max:500'],
            'external_id' => ['nullable', 'string', 'max:100'],
            'fetched_at' => ['nullable', 'date'],
        ], [
            'url.url' => '链接需要以 http:// 或 https:// 开头。',
        ], [
            'platform_id' => '所属平台',
            'rank' => '排名',
            'title' => '标题',
            'url' => '链接',
            'hot_value' => '热度值',
            'label' => '热度标签',
            'description' => '摘要',
            'external_id' => '平台条目 ID',
            'fetched_at' => '抓取时间',
        ]);

        return $data;
    }
}
