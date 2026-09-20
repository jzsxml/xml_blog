<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    /**
     * 单页列表。
     */
    public function index(): View
    {
        return view('admin.pages.index', [
            'pages' => Page::query()->ordered()->get(),
        ]);
    }

    /**
     * 新建单页表单。
     */
    public function create(): View
    {
        return view('admin.pages.form', [
            'page' => new Page(['status' => 'published', 'sort_order' => Page::query()->max('sort_order') + 1]),
        ]);
    }

    /**
     * 保存新单页。
     */
    public function store(Request $request): RedirectResponse
    {
        $page = Page::create($this->validatedData($request));

        return redirect()
            ->route('admin.pages.index')
            ->with('success', "单页《{$page->title}》创建成功。");
    }

    /**
     * 编辑单页表单。
     */
    public function edit(Page $page): View
    {
        return view('admin.pages.form', [
            'page' => $page,
        ]);
    }

    /**
     * 更新单页。
     */
    public function update(Request $request, Page $page): RedirectResponse
    {
        $page->update($this->validatedData($request, $page));

        return redirect()
            ->route('admin.pages.index')
            ->with('success', "单页《{$page->title}》已更新。");
    }

    /**
     * 删除单页。
     */
    public function destroy(Page $page): RedirectResponse
    {
        $title = $page->title;
        $page->delete();

        return redirect()
            ->route('admin.pages.index')
            ->with('success', "单页《{$title}》已删除。");
    }

    /**
     * 校验并整理单页数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request, ?Page $page = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'content' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (trim(strip_tags((string) $value)) === '') {
                        $fail('单页内容不能为空。');
                    }
                },
            ],
            'status' => ['required', 'in:draft,published'],
            'show_in_nav' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], [
            'title' => '标题',
            'slug' => '链接别名',
            'description' => '描述',
            'content' => '正文',
            'status' => '状态',
            'show_in_nav' => '显示在导航',
            'sort_order' => '排序',
        ]);

        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $page?->id);
        $data['show_in_nav'] = $request->boolean('show_in_nav');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }

    /**
     * 生成唯一的 slug。
     */
    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'page-'.Str::lower(Str::random(6));
        $slug = $base;
        $index = 2;

        while (Page::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }
}
