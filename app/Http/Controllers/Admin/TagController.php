<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TagController extends Controller
{
    /**
     * 标签列表。
     */
    public function index(): View
    {
        return view('admin.tags.index', [
            'tags' => Tag::query()
                ->withCount('posts')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * 新建标签表单。
     */
    public function create(): View
    {
        return view('admin.tags.form', [
            'tag' => new Tag,
        ]);
    }

    /**
     * 保存新标签。
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'slug' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => '名称', 'slug' => '标识']);

        $tag = Tag::create([
            'name' => $data['name'],
            'slug' => Tag::uniqueSlug(
                ($data['slug'] ?? null) ?: Tag::makeSlug($data['name']),
            ),
        ]);

        return redirect()
            ->route('admin.tags.index')
            ->with('success', "标签「{$tag->name}」创建成功。");
    }

    /**
     * 编辑标签表单。
     */
    public function edit(Tag $tag): View
    {
        return view('admin.tags.form', [
            'tag' => $tag->loadCount('posts'),
        ]);
    }

    /**
     * 更新标签。
     */
    public function update(Request $request, Tag $tag): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'slug' => ['nullable', 'string', 'max:255'],
        ], [], ['name' => '名称', 'slug' => '标识']);

        $tag->update([
            'name' => $data['name'],
            'slug' => Tag::uniqueSlug(
                ($data['slug'] ?? null) ?: Tag::makeSlug($data['name']),
                $tag->id,
            ),
        ]);

        return redirect()
            ->route('admin.tags.index')
            ->with('success', "标签「{$tag->name}」已更新。");
    }

    /**
     * 删除标签会同时解除与文章的关联。
     */
    public function destroy(Tag $tag): RedirectResponse
    {
        $name = $tag->name;
        $tag->delete();

        return redirect()
            ->route('admin.tags.index')
            ->with('success', "标签「{$name}」已删除，相关文章不受影响。");
    }

    /**
     * 批量删除标签：先解除与文章 / 资源 / 收藏的关联，再删除标签本身。
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);
        $tags = Tag::query()->whereIn('id', $ids)->get();

        foreach ($tags as $tag) {
            $tag->posts()->detach();
            $tag->resources()->detach();
            $tag->bookmarks()->detach();
            $tag->delete();
        }

        return back()->with('success', '已删除 '.$tags->count().' 个标签，相关文章、资源与收藏不受影响。');
    }

    /**
     * 取出勾选的标签 ID：至少勾一条，并只保留真实存在的记录。
     *
     * @return list<int>
     */
    protected function selectedIds(Request $request): array
    {
        $ids = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ], [
            'ids.required' => '请先勾选要操作的标签。',
            'ids.min' => '请先勾选要操作的标签。',
        ], [
            'ids' => '标签',
        ])['ids'];

        return Tag::query()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }
}
