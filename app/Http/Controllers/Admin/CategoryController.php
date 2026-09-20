<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    /**
     * 分类列表（按层级展示）。
     */
    public function index(): View
    {
        return view('admin.categories.index', [
            'nodes' => Category::tree(),
        ]);
    }

    /**
     * 新建分类表单。
     */
    public function create(): View
    {
        return view('admin.categories.form', [
            'category' => new Category(),
            'nodes' => Category::tree(),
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
        $excluded = $category->descendantIds();

        return view('admin.categories.form', [
            'category' => $category,
            // 不能把分类挂到自己或自己的子分类下，避免形成环
            'nodes' => Category::tree()
                ->reject(fn (array $node) => in_array($node['category']->id, $excluded, true))
                ->values(),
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
     * 删除分类：其下文章变为未分类，子分类变为顶级分类。
     */
    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $children = $category->children()->count();
        $category->delete();

        $message = "分类「{$name}」已删除，原文章变为未分类。";

        if ($children > 0) {
            $message .= "{$children} 个子分类已变为顶级分类。";
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', $message);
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
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:500'],
        ], [], [
            'name' => '名称',
            'slug' => '链接别名',
            'parent_id' => '上级分类',
            'description' => '描述',
        ]);

        $parentId = $data['parent_id'] ?? null;

        if (! Category::isValidParent($parentId, $category?->id)) {
            throw ValidationException::withMessages([
                'parent_id' => '上级分类不能是自己或自己的子分类。',
            ]);
        }

        $data['parent_id'] = $parentId;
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
