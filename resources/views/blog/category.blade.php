@extends('layouts.site')

@section('title', $category->name)
@section('description', $category->description ?: $category->name . ' 分类下的全部文章。')

@push('vite')
    @vite('resources/js/blog-articles.js')
@endpush

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $posts])

    <x-seo.breadcrumbs :items="collect([
        ['name' => '首页', 'url' => route('home')],
        ['name' => '文章栏目', 'url' => route('posts.index')],
    ])->concat($ancestors->map(fn ($ancestor) => [
        'name' => $ancestor->name,
        'url' => route('categories.show', $ancestor),
    ]))->push(['name' => $category->name])->all()" />

    <header class="relative isolate mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950 to-violet-950 px-6 py-10 text-white sm:px-10 sm:py-11">
        <canvas data-articles-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        <div aria-hidden="true" class="pointer-events-none absolute -right-12 top-0 h-64 w-64 rounded-full bg-indigo-500/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/4 h-48 w-48 rounded-full bg-violet-500/20 blur-3xl"></div>

        <div class="relative z-10">
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-indigo-200/90">Category</p>

            <div class="mt-2 flex flex-wrap items-end gap-3">
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $category->name }}</h1>
                <span class="mb-1 rounded-full bg-white/15 px-3 py-1 text-sm font-medium text-indigo-100 backdrop-blur">
                    {{ $posts->total() }} 篇
                </span>
            </div>

            @if ($category->description)
                <p class="mt-3 max-w-2xl text-sm leading-relaxed text-indigo-100/90 sm:text-base">{{ $category->description }}</p>
            @else
                <p class="mt-3 text-sm text-indigo-200/80">
                    浏览「{{ $category->name }}」分类下的全部文章
                    @if ($children->isNotEmpty())
                        （列表已含所有子分类）
                    @endif
                </p>
            @endif

            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-indigo-200/90">
                <a href="{{ route('posts.index') }}" class="font-medium text-white transition hover:text-indigo-100 hover:underline">← 文章栏目</a>
                @if ($category->parent)
                    <span class="text-indigo-300/50">·</span>
                    <span>
                        上级：
                        <a href="{{ route('categories.show', $category->parent) }}" class="font-medium text-white hover:underline">
                            {{ $category->parent->name }}
                        </a>
                    </span>
                @endif
            </div>

            @if ($children->isNotEmpty())
                <nav class="mt-6 border-t border-white/10 pt-5" aria-label="子分类">
                    <p class="text-xs font-semibold uppercase tracking-wider text-indigo-200/80">子分类</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($children as $child)
                            <a href="{{ route('categories.show', $child) }}"
                               class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-3.5 py-1.5 text-sm font-medium text-white backdrop-blur transition hover:border-white/35 hover:bg-white/20">
                                {{ $child->name }}
                                <span class="text-xs text-indigo-200/90">{{ $child->posts_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </nav>
            @endif
        </div>
    </header>

    @if ($posts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-gradient-to-b from-white to-slate-50 px-6 py-16 text-center">
            <p class="font-medium text-slate-600">该分类下还没有文章</p>
            <p class="mt-1 text-sm text-slate-400">可以先浏览其它分类，或回到文章栏目</p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('posts.index') }}"
                   class="inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                    文章栏目
                </a>
                <a href="{{ route('home') }}"
                   class="inline-flex rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:border-indigo-200 hover:text-indigo-600">
                    返回首页
                </a>
            </div>
        </div>
    @else
        <div class="mb-5 flex items-baseline justify-between gap-3 border-b border-slate-200 pb-3">
            <h2 class="text-lg font-semibold text-slate-900">文章列表</h2>
            <span class="shrink-0 text-sm tabular-nums text-slate-400">
                第 {{ $posts->firstItem() }}–{{ $posts->lastItem() }} 篇，共 {{ $posts->total() }} 篇
            </span>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($posts as $post)
                @include('blog.partials.post-card', ['post' => $post, 'showCategory' => false])
            @endforeach
        </div>

        <div class="mt-10">
            {{ $posts->links() }}
        </div>
    @endif
@endsection