@extends('layouts.site')

@section('title', '文章栏目')
@section('description', '全部博客文章：按分类浏览、站内搜索与分页阅读。')

@push('vite')
    @vite('resources/js/blog-articles.js')
@endpush

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $posts])

    <x-seo.breadcrumbs :items="[
        ['name' => '首页', 'url' => route('home')],
        ['name' => '文章栏目'],
    ]" />

    <header class="relative isolate mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-950 via-indigo-900 to-violet-900 px-6 py-10 text-white sm:px-10 sm:py-12">
        <canvas data-articles-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        <div aria-hidden="true" class="pointer-events-none absolute -right-16 top-0 h-72 w-72 rounded-full bg-violet-500/30 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-indigo-400/20 blur-3xl"></div>

        <div class="relative z-10 mx-auto max-w-3xl">
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-indigo-200/90">Blog Archive</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">文章栏目</h1>
            <p class="mt-3 max-w-xl text-sm leading-relaxed text-indigo-100/90 sm:text-base">
                整理好的长文与笔记都在这里。当前共 <span class="font-semibold text-white">{{ $stats['posts'] }}</span> 篇已发布文章，
                覆盖 <span class="font-semibold text-white">{{ $stats['categories'] }}</span> 个分类。
            </p>

            <form action="{{ route('posts.index') }}" method="GET"
                  class="mt-8 flex max-w-xl flex-col gap-2 sm:flex-row sm:items-center"
                  role="search">
                <label class="relative min-w-0 flex-1">
                    <span class="sr-only">搜索文章</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search" name="q" value="{{ $search }}" data-articles-search
                           placeholder="搜索标题或正文… 按 / 快速聚焦"
                           class="w-full rounded-xl border-0 bg-white py-3 pl-10 pr-3 text-sm text-slate-800 shadow-lg outline-none ring-1 ring-white/30 placeholder:text-slate-400 focus:ring-2 focus:ring-indigo-300">
                </label>
                <button type="submit"
                        class="shrink-0 rounded-xl bg-white px-6 py-3 text-sm font-semibold text-indigo-900 shadow-lg transition hover:bg-indigo-50">
                    搜索
                </button>
            </form>

            <p class="mt-4 text-xs text-indigo-200/80">
                <a href="{{ route('feed') }}" class="font-medium text-white/90 underline decoration-indigo-300/50 underline-offset-2 transition hover:text-white">Atom 订阅</a>
                · 订阅最新发布文章
            </p>
        </div>
    </header>

    @if ($categories->isNotEmpty())
        <nav class="mb-6 flex flex-wrap items-center gap-2" aria-label="文章分类">
            <span class="mr-1 text-xs font-semibold uppercase tracking-wider text-slate-400">分类</span>
            <a href="{{ route('posts.index', array_filter(['q' => $search])) }}"
               class="rounded-full border border-indigo-600 bg-indigo-600 px-3.5 py-1.5 text-sm font-medium text-white shadow-sm transition {{ $search === '' ? '' : 'opacity-90' }}">
                全部
            </a>
            @foreach ($categories as $node)
                <a href="{{ route('categories.show', $node['category']) }}"
                   class="rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">
                    {{ $node['category']->name }}
                    <span class="ml-1 text-xs text-slate-400">{{ $node['posts_total'] }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_16.5rem] lg:gap-10">
        <div class="min-w-0">
            @if ($featured && $search === '')
                <article class="group mb-8 overflow-hidden rounded-2xl border border-indigo-100 bg-gradient-to-br from-indigo-50/80 to-white p-1 shadow-sm">
                    <div class="flex flex-col overflow-hidden rounded-[0.9rem] bg-white sm:flex-row">
                        @if ($featured->coverUrl())
                            <a href="{{ route('posts.show', $featured) }}" tabindex="-1" aria-hidden="true"
                               class="relative block aspect-[16/9] w-full shrink-0 overflow-hidden bg-slate-100 sm:w-52 sm:aspect-auto sm:h-auto sm:min-h-[11rem]">
                                <img src="{{ $featured->coverUrl() }}" alt="" width="400" height="225"
                                     class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            </a>
                        @endif
                        <div class="flex min-w-0 flex-1 flex-col justify-center p-5 sm:p-6">
                            <span class="w-fit rounded-full bg-indigo-600 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-white">最新</span>
                            <h2 class="mt-2 text-lg font-bold text-slate-900">
                                <a href="{{ route('posts.show', $featured) }}" class="transition group-hover:text-indigo-600">{{ $featured->title }}</a>
                            </h2>
                            <p class="mt-2 line-clamp-2 text-sm text-slate-500">
                                {{ $featured->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($featured->content), 120) }}
                            </p>
                            <a href="{{ route('posts.show', $featured) }}" class="mt-3 text-sm font-semibold text-indigo-600 hover:text-indigo-700">阅读全文 →</a>
                        </div>
                    </div>
                </article>
            @endif

            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                <div class="min-w-0">
                    <h2 class="text-lg font-semibold text-slate-900">
                        @if ($search !== '')
                            “{{ $search }}” 的搜索结果
                        @else
                            全部文章
                        @endif
                    </h2>
                    <p class="mt-0.5 text-sm tabular-nums text-slate-400">共 {{ $totalCount }} 篇</p>
                </div>
                @include('blog.partials.post-list-view-toggle')
            </div>

            @if ($posts->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-gradient-to-b from-white to-slate-50 px-6 py-16 text-center">
                    <p class="font-medium text-slate-600">暂时没有找到相关文章</p>
                    <p class="mt-1 text-sm text-slate-400">换个关键词，或从上方分类进入</p>
                    <a href="{{ route('posts.index') }}" class="mt-4 inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">浏览全部文章</a>
                </div>
            @else
                @include('blog.partials.post-list-dual', ['posts' => $posts, 'showCategory' => true])

                <div class="mt-10">
                    {{ $posts->links() }}
                </div>
            @endif
        </div>

        <aside class="space-y-5 lg:sticky lg:top-24">
            @if ($hotPosts->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">阅读排行</h2>
                    <ol class="mt-4 space-y-3">
                        @foreach ($hotPosts as $index => $item)
                            <li class="flex gap-2.5 text-sm">
                                <span class="w-5 shrink-0 text-center font-bold {{ $index < 3 ? 'text-indigo-600' : 'text-slate-300' }}">{{ $index + 1 }}</span>
                                <a href="{{ route('posts.show', $item) }}" class="line-clamp-2 min-w-0 text-slate-700 transition hover:text-indigo-600">{{ $item->title }}</a>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($hotTags->isNotEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">标签云</h2>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($hotTags as $tag)
                            <a href="{{ route('tags.show', $tag) }}"
                               class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-600">
                                #{{ $tag->name }}
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="rounded-2xl border border-dashed border-indigo-200 bg-indigo-50/50 p-5 text-sm text-indigo-900">
                <p class="font-semibold">按分类深入阅读</p>
                <p class="mt-1 text-indigo-800/80">点击顶部分类标签，可进入该分类的专属列表页（含子分类文章）。</p>
                <a href="{{ route('home') }}" class="mt-3 inline-block font-medium text-indigo-600 hover:underline">← 返回首页</a>
            </section>
        </aside>
    </div>
@endsection