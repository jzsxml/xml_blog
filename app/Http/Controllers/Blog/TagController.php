<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use Illuminate\Contracts\View\View;

class TagController extends Controller
{
    /**
     * 标签下的文章列表。
     */
    public function show(Tag $tag): View
    {
        $posts = Post::query()
            ->published()
            ->with(['category', 'tags'])
            ->withTag($tag)
            ->latest('published_at')
            ->paginate(6);

        return view('blog.tag', [
            'tag' => $tag,
            'posts' => $posts,
            'tags' => Tag::cloud(24),
            'categories' => Category::tree(),
        ]);
    }
}
