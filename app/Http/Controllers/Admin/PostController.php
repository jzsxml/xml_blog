<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ValidatesBulkIds;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PostController extends Controller
{
    use ValidatesBulkIds;
    /**
     * 文章列表。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $posts = Post::query()
            ->with(['category', 'tags'])
            ->search($search)
            ->when(in_array($status, ['draft', 'published', 'scheduled'], true), fn ($query) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.posts.index', [
            'posts' => $posts,
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * 新建文章表单。
     */
    public function create(): View
    {
        return view('admin.posts.form', [
            'post' => new Post(['status' => 'draft']),
            'categories' => Category::tree(),
            'tagNames' => Tag::nameList(),
        ]);
    }

    /**
     * 保存新文章。
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['user_id'] = $request->user()->id;
        $data['cover_image'] = $this->resolveCover($request);

        $post = Post::create($data);
        $post->tags()->sync(Tag::resolveIds($request->input('tags')));

        return redirect()
            ->route('admin.posts.index')
            ->with('success', "文章《{$post->title}》创建成功。");
    }

    /**
     * 编辑文章表单。
     */
    public function edit(Post $post): View
    {
        return view('admin.posts.form', [
            'post' => $post->load('tags'),
            'categories' => Category::tree(),
            'tagNames' => Tag::nameList(),
        ]);
    }

    /**
     * 更新文章。
     */
    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $this->validatedData($request, $post);
        $data['cover_image'] = $this->resolveCover($request, $post);

        $post->update($data);
        $post->tags()->sync(Tag::resolveIds($request->input('tags')));

        return redirect()
            ->route('admin.posts.index')
            ->with('success', "文章《{$post->title}》已更新。");
    }

    /**
     * 删除文章。
     */
    public function destroy(Post $post): RedirectResponse
    {
        $title = $post->title;

        $this->deleteCoverFile($post->cover_image);
        $post->delete();

        return redirect()
            ->route('admin.posts.index')
            ->with('success', "文章《{$title}》已删除。");
    }

    /**
     * 批量删除文章：封面图文件一并清理。
     */
    public function destroyMany(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);
        $posts = Post::query()->whereIn('id', $ids)->get();

        foreach ($posts as $post) {
            $this->deleteCoverFile($post->cover_image);
            $post->tags()->detach();
            $post->delete();
        }

        return back()->with('success', '已删除 '.$posts->count().' 篇文章。');
    }

    /**
     * 批量发布 / 转为草稿。
     */
    public function updateStatus(Request $request): RedirectResponse
    {
        $ids = $this->selectedIds($request);

        $status = (string) $request->validate([
            'status' => ['required', 'in:draft,published'],
        ], [], ['status' => '状态'])['status'];

        $posts = Post::query()->whereIn('id', $ids)->get();

        foreach ($posts as $post) {
            $attributes = ['status' => $status];

            // 首次发布时补上发布时间，与单条编辑的行为保持一致
            if ($status === 'published' && $post->published_at === null) {
                $attributes['published_at'] = now();
            }

            $post->update($attributes);
        }

        $action = $status === 'published' ? '发布' : '转为草稿';

        return back()->with('success', '已把 '.$posts->count().' 篇文章'.$action.'。');
    }

    /**
     * 取出勾选的文章 ID：至少勾一条，并只保留真实存在的记录。
     *
     * @return list<int>
     */
    protected function selectedIds(Request $request): array
    {
        $ids = $request->validate(
            $this->bulkIdRules('文章'),
            $this->bulkIdMessages('文章'),
            ['ids' => '文章'],
        )['ids'];

        return Post::query()
            ->whereIn('id', $ids)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * 处理封面图上传：上传新图会替换旧图，勾选移除则清空。
     */
    protected function resolveCover(Request $request, ?Post $post = null): ?string
    {
        $current = $post?->cover_image;

        if ($request->hasFile('cover_image')) {
            $this->deleteCoverFile($current);

            return $request->file('cover_image')->store('covers', 'public');
        }

        if ($request->boolean('remove_cover')) {
            $this->deleteCoverFile($current);

            return null;
        }

        return $current;
    }

    /**
     * 删除本地上传的封面文件（外部链接不受影响）。
     */
    protected function deleteCoverFile(?string $path): void
    {
        if (blank($path) || Str::startsWith($path, ['http://', 'https://', '//', '/'])) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /**
     * 校验并整理文章数据。
     *
     * @return array<string, mixed>
     */
    protected function validatedData(Request $request, ?Post $post = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (trim(strip_tags((string) $value)) === '') {
                        $fail('正文内容不能为空。');
                    }
                },
            ],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:4096'],
            'remove_cover' => ['nullable', 'boolean'],
            'tags' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:draft,published,scheduled'],
            'published_at' => ['nullable', 'date'],
        ], [], [
            'title' => '标题',
            'slug' => '链接别名',
            'category_id' => '分类',
            'excerpt' => '摘要',
            'content' => '正文',
            'cover_image' => '封面图',
            'tags' => '标签',
            'status' => '状态',
            'published_at' => '发布时间',
        ]);

        unset($data['tags'], $data['remove_cover']);

        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $post?->id);

        $publishedAt = filled($data['published_at'] ?? null)
            ? Carbon::parse($data['published_at'])
            : null;

        if ($data['status'] === 'scheduled') {
            if ($publishedAt === null) {
                throw ValidationException::withMessages([
                    'published_at' => '定时发布请选择未来的发布时间。',
                ]);
            }

            if ($publishedAt->lte(now())) {
                throw ValidationException::withMessages([
                    'published_at' => '定时发布时间必须晚于当前时间；要立即发布请选择「已发布」。',
                ]);
            }

            $data['published_at'] = $publishedAt;

            return $data;
        }

        if ($data['status'] === 'published') {
            if ($publishedAt !== null && $publishedAt->gt(now())) {
                $data['status'] = 'scheduled';
                $data['published_at'] = $publishedAt;

                return $data;
            }

            $data['published_at'] = $publishedAt ?? now();

            return $data;
        }

        $data['published_at'] = $publishedAt;

        return $data;
    }

    /**
     * 生成唯一的 slug。
     */
    protected function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'post-'.Str::lower(Str::random(6));
        $slug = $base;
        $index = 2;

        while (Post::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }
}
