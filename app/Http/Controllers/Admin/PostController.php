<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostController extends Controller
{
    /**
     * 文章列表。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $posts = Post::query()
            ->with('category')
            ->search($search)
            ->when(in_array($status, ['draft', 'published'], true), fn ($query) => $query->where('status', $status))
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
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /**
     * 保存新文章。
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $data['user_id'] = $request->user()->id;

        $post = Post::create($data);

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
            'post' => $post,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    /**
     * 更新文章。
     */
    public function update(Request $request, Post $post): RedirectResponse
    {
        $post->update($this->validatedData($request, $post));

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
        $post->delete();

        return redirect()
            ->route('admin.posts.index')
            ->with('success', "文章《{$title}》已删除。");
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
            'cover_image' => ['nullable', 'url', 'max:255'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
        ], [], [
            'title' => '标题',
            'slug' => '链接别名',
            'category_id' => '分类',
            'excerpt' => '摘要',
            'content' => '正文',
            'cover_image' => '封面图',
            'status' => '状态',
            'published_at' => '发布时间',
        ]);

        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $post?->id);

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if ($data['status'] === 'draft') {
            $data['published_at'] = $data['published_at'] ?? null;
        }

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
