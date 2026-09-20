<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * 分类列表。
     */
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()
                ->withCount('posts')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * 新建分类表单。
     */
    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(),
        ]);
    }

    /**
     * 保存新分类。
     */
    public function store(Request $request): RedirectResponse
    {
        $category = Category::create($this->validatedData($request));

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "分类「{$category->name}」创建成功。");
    }

    /**
     * 编辑分类表单。
     */
    public function edit(Category $category): View
    {
        return view('admin.categories.form', [
            'category' => $category,
        ]);
    }

    /**
     * 更新分类。
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validatedData($request, $category));

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "分类「{$category->name}」已更新。");
    }

    /**
     * 删除分类，其下文章会变为未分类。
     */
    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "分类「{$name}」已删除，原文章已变为未分类。");
    }

    /**
     * 校验并整理分类数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [], [
            'name' => '名称',
            'slug' => '链接别名',
            'description' => '描述',
        ]);

        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name'], $category?->id);

        return $data;
    }

    /**
     * 生成唯一的 slug。
     */
    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'category-'.Str::lower(Str::random(6));
        $slug = $base;
        $index = 2;

        while (Category::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }
}
