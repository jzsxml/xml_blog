@extends('layouts.site')

@section('title', $post->title)
@section('description', $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 120))

@section('content')
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <article class="min-w-0">
            <nav class="mb-4 flex items-center gap-2 text-sm text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
                <span>/</span>
                @if ($post->category)
                    <a href="{{ route('categories.show', $post->category) }}" class="hover:text-indigo-600">{{ $post->category->name }}</a>
                @else
                    <span>未分类</span>
                @endif
            </nav>

            <h1 class="text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">{{ $post->title }}</h1>

            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-500">
                <span>作者：{{ $post->author?->name ?? '匿名' }}</span>
                <span>发布于 {{ $post->published_at?->format('Y-m-d') }}</span>
                <span>{{ $post->views }} 次阅读</span>
            </div>

            <div class="mt-8 h-52 overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 via-violet-500 to-sky-400 sm:h-64">
                @if ($post->cover_image)
                    <img src="{{ $post->cover_image }}" alt="{{ $post->title }}" class="h-full w-full object-cover">
                @endif
            </div>

            @if ($post->excerpt)
                <p class="mt-8 border-l-4 border-indigo-200 bg-indigo-50/60 px-5 py-4 text-slate-600">
                    {{ $post->excerpt }}
                </p>
            @endif

            <div class="article-body mt-8 max-w-none">
                {!! $post->renderedContent() !!}
            </div>

            <div class="mt-10 flex items-center justify-between border-t border-slate-200 pt-6">
                <a href="{{ route('home') }}" class="text-sm font-medium text-indigo-600 hover:underline">← 返回文章列表</a>
            </div>
        </article>

        <aside class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">分类</h2>
                <ul class="mt-4 space-y-2 text-sm">
                    @forelse ($categories as $category)
                        <li>
                            <a href="{{ route('categories.show', $category) }}"
                               class="flex items-center justify-between rounded-lg px-3 py-2 text-slate-600 transition hover:bg-slate-50 hover:text-indigo-600 {{ $post->category_id === $category->id ? 'bg-indigo-50 text-indigo-600' : '' }}">
                                <span>{{ $category->name }}</span>
                                <span class="text-xs text-slate-400">{{ $category->posts_count }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-3 text-slate-400">暂无分类</li>
                    @endforelse
                </ul>
            </div>

            @if ($related->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">相关文章</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($related as $item)
                            <li>
                                <a href="{{ route('posts.show', $item) }}" class="block leading-snug text-slate-600 transition hover:text-indigo-600">
                                    {{ $item->title }}
                                </a>
                                <span class="text-xs text-slate-400">{{ $item->published_at?->format('Y-m-d') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
@endsection
