@extends('layouts.site')

@section('title', $category->name)
@section('description', $category->description ?: $category->name . ' 分类下的全部文章。')

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $posts])

    <x-seo.breadcrumbs :items="collect([
        ['name' => '首页', 'url' => route('home')],
        ['name' => '文章栏目', 'url' => route('posts.index')],
    ])->concat($ancestors->map(fn ($ancestor) => [
        'name' => $ancestor->name,
        'url' => route('categories.show', $ancestor),
    ]))->push(['name' => $category->name])->all()" />

    <header class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-slate-900">{{ $category->name }}</h1>

        @if ($category->description)
            <p class="mt-2 text-sm text-slate-500">{{ $category->description }}</p>
        @endif

        <p class="mt-3 text-sm text-slate-400">
            共 {{ $posts->total() }} 篇文章
            @if ($category->parent)
                · 上级分类
                <a href="{{ route('categories.show', $category->parent) }}" class="font-medium text-indigo-600 hover:underline">{{ $category->parent->name }}</a>
            @endif
        </p>

        @if ($children->isNotEmpty())
            <div class="mt-5 border-t border-slate-100 pt-4">
                <p class="tool-label mb-0">子分类</p>
                <div class="mt-2.5 flex flex-wrap gap-2">
                    @foreach ($children as $child)
                        <a href="{{ route('categories.show', $child) }}" class="tool-chip">
                            {{ $child->name }}
                            <span class="text-xs text-slate-400">{{ $child->posts_count }}</span>
                        </a>
                    @endforeach
                </div>
                <p class="tool-hint">下方列表已包含全部子分类下的文章。</p>
            </div>
        @endif
    </header>

    @if ($posts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">该分类下还没有文章。</p>
            <a href="{{ route('posts.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">去看看其他文章</a>
        </div>
    @else
        {{-- 卡片标题是 h3，这里补一个语义层的 h2，避免 h1 → h3 跳级 --}}
        <h2 class="sr-only">文章列表</h2>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                @include('blog.partials.post-card', ['post' => $post])
            @endforeach
        </div>

        <div class="mt-10">
            {{ $posts->links() }}
        </div>
    @endif
@endsection
