@extends('layouts.site')

@section('title', $page->title)
@section('description', $page->description ?: $page->plainContent(120))

@section('content')
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <article class="min-w-0">
            <nav class="mb-4 flex items-center gap-2 text-sm text-slate-400">
                <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
                <span>/</span>
                <span class="text-slate-500">{{ $page->title }}</span>
            </nav>

            <h1 class="text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">{{ $page->title }}</h1>

            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-500">
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">单页</span>
                <span>最后更新 {{ $page->updated_at?->format('Y-m-d') }}</span>
            </div>

            @if ($page->description)
                <p class="mt-8 border-l-4 border-indigo-200 bg-indigo-50/60 px-5 py-4 text-slate-600">
                    {{ $page->description }}
                </p>
            @endif

            <div class="article-body mt-8 max-w-none">
                {!! $page->renderedContent() !!}
            </div>

            <x-blocks position="page_bottom" class="mt-10 space-y-4" />

            <div class="mt-10 flex items-center justify-between border-t border-slate-200 pt-6 text-sm">
                <a href="{{ route('home') }}" class="font-medium text-indigo-600 hover:underline">← 返回首页</a>
                <a href="{{ route('tools.index') }}" class="text-slate-400 transition hover:text-indigo-600">看看在线工具 →</a>
            </div>
        </article>

        <aside class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">单页导航</h2>
                <ul class="mt-4 space-y-1 text-sm">
                    @forelse ($pages as $item)
                        <li>
                            <a href="{{ route('pages.show', $item) }}"
                               class="flex items-center justify-between rounded-lg px-3 py-2 transition {{ $item->id === $page->id ? 'bg-indigo-50 font-medium text-indigo-600' : 'text-slate-600 hover:bg-slate-50 hover:text-indigo-600' }}">
                                <span>{{ $item->title }}</span>
                                @if ($item->show_in_nav)
                                    <span class="text-[11px] text-slate-400">导航</span>
                                @endif
                            </a>
                        </li>
                    @empty
                        <li class="px-3 text-slate-400">暂无单页</li>
                    @endforelse
                </ul>
            </div>

            @if ($recentPosts->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">最新文章</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($recentPosts as $post)
                            <li>
                                <a href="{{ route('posts.show', $post) }}" class="block leading-snug text-slate-600 transition hover:text-indigo-600">
                                    {{ $post->title }}
                                </a>
                                <span class="text-xs text-slate-400">{{ $post->published_at?->format('Y-m-d') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
@endsection
