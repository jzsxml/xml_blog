<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PostController extends Controller
{
    /**
     * 前台首页：文章列表、搜索与分类筛选。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category') ?: null;

        $posts = Post::query()
            ->published()
            ->with(['category', 'author'])
            ->search($search)
            ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
            ->latest('published_at')
            ->paginate(6)
            ->withQueryString();

        return view('blog.index', [
            'posts' => $posts,
            'categories' => $this->categories(),
            'activeCategory' => $categoryId,
            'search' => $search,
        ]);
    }

    /**
     * 文章详情页。
     */
    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->with(['category', 'author'])
            ->where('slug', $slug)
            ->firstOrFail();

        $post->increment('views');

        $related = Post::query()
            ->published()
            ->whereKeyNot($post->getKey())
            ->when($post->category_id, fn ($query) => $query->where('category_id', $post->category_id))
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('blog.show', [
            'post' => $post,
            'related' => $related,
            'categories' => $this->categories(),
        ]);
    }

    /**
     * 带已发布文章数量的分类集合。
     */
    protected function categories()
    {
        return Category::query()
            ->withCount(['posts' => fn ($query) => $query->published()])
            ->orderBy('name')
            ->get();
    }
}
