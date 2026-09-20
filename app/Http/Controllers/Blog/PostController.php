<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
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
        $categoryIds = null;

        if ($categoryId !== null) {
            // 选中父分类时，同时展示其子分类下的文章
            $categoryIds = Category::find($categoryId)?->descendantIds() ?? [];
        }

        $posts = Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->search($search)
            ->when($categoryIds !== null, fn ($query) => $query->inCategories($categoryIds))
            ->latest('published_at')
            ->paginate(6)
            ->withQueryString();

        return view('blog.index', [
            'posts' => $posts,
            'categories' => Category::rootsWithCounts(),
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
            ->with(['category', 'author', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        $post->increment('views');

        $related = Post::query()
            ->published()
            ->with('category')
            ->whereKeyNot($post->getKey())
            ->when($post->category_id, fn ($query) => $query->where('category_id', $post->category_id))
            ->latest('published_at')
            ->take(3)
            ->get();

        return view('blog.show', [
            'post' => $post,
            'related' => $related,
            'categories' => Category::tree(),
            'tags' => Tag::cloud(20),
        ]);
    }
}
