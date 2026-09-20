<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Contracts\View\View;

class CategoryController extends Controller
{
    /**
     * 分类下的文章列表。
     */
    public function show(Category $category): View
    {
        $posts = $category->posts()
            ->published()
            ->with(['category', 'author'])
            ->latest('published_at')
            ->paginate(6);

        return view('blog.category', [
            'category' => $category,
            'posts' => $posts,
            'categories' => Category::query()
                ->withCount(['posts' => fn ($query) => $query->published()])
                ->orderBy('name')
                ->get(),
        ]);
    }
}
