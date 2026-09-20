<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Contracts\View\View;

class CategoryController extends Controller
{
    /**
     * 分类下的文章列表（含子分类），并展示子分类入口。
     */
    public function show(Category $category): View
    {
        $posts = Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->inCategories($category->descendantIds())
            ->latest('published_at')
            ->paginate(6);

        return view('blog.category', [
            'category' => $category,
            'ancestors' => $category->ancestors(),
            'children' => $category->children()
                ->withCount(['posts' => fn ($query) => $query->published()])
                ->get(),
            'posts' => $posts,
            'categories' => Category::tree(),
        ]);
    }
}
