@extends('layouts.site')

@section('title', '首页')

@push('vite')
    @vite('resources/js/blog-home.js')
@endpush

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $posts])

    @php
        $heroName = ($profile['name'] ?? '') !== '' ? $profile['name'] : $siteName;
        $heroAvatar = $profile['avatar'] ?? '';
        $heroBio = trim((string) ($profile['bio'] ?? ''));
    @endphp

    <header class="relative isolate mb-6 overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-500 to-violet-600 px-5 py-8 text-white shadow-lg sm:px-10 sm:py-11">
        <canvas data-home-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        <div aria-hidden="true" class="pointer-events-none absolute top-0 right-0 h-64 w-64 rounded-full bg-white/10 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-20 left-1/4 h-52 w-52 rounded-full bg-violet-400/25 blur-3xl"></div>

        <div class="relative z-10 mx-auto max-w-3xl text-center">
            <div class="mx-auto h-[4.5rem] w-[4.5rem] overflow-hidden rounded-2xl bg-white/15 shadow-lg ring-4 ring-white/20 sm:h-20 sm:w-20">
                @if ($heroAvatar !== '')
                    <img src="{{ $heroAvatar }}" alt="{{ $heroName }}" width="80" height="80"
                         class="h-full w-full object-cover" decoding="async">
                @else
                    <span class="grid h-full w-full place-items-center text-2xl font-bold text-white">
                        {{ mb_substr($heroName, 0, 1) }}
                    </span>
                @endif
            </div>

            <p class="mt-4 text-xs font-semibold uppercase tracking-[0.2em] text-indigo-100/90">Welcome</p>

            <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl md:text-4xl">{{ $heroName }}</h1>

            @if ($heroBio !== '' && $search === '' && ! $activeCategory)
                <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-indigo-100/95 sm:text-[15px]">{{ $heroBio }}</p>
            @endif

            @if (! empty($heroVerses) && $search === '' && ! $activeCategory)
                <p class="mt-3 min-h-[1.6em] text-sm leading-relaxed text-indigo-50 sm:text-[15px]"
                   data-hero-typing
                   data-hero-typing-lines="{{ json_encode($heroVerses, JSON_UNESCAPED_UNICODE) }}">
                    <span class="hero-verse-text" data-hero-typing-text></span><span
                        aria-hidden="true"
                        class="hero-caret ml-0.5 inline-block h-[1em] w-[2px] translate-y-[0.15em] rounded-sm bg-indigo-50"></span>
                </p>
                <noscript>
                    <p class="mt-3 text-sm text-indigo-50">{{ $heroVerses[0] }}</p>
                </noscript>
            @endif

            <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs text-indigo-100/90">
                <span class="rounded-full bg-white/10 px-3 py-1 backdrop-blur">{{ $stats['posts'] }} 篇文章</span>
                <span class="rounded-full bg-white/10 px-3 py-1 backdrop-blur">{{ $stats['categories'] }} 个分类</span>
                <span class="rounded-full bg-white/10 px-3 py-1 backdrop-blur">{{ $stats['tags'] }} 个标签</span>
            </div>

            @if ($search === '' && ! $activeCategory)
                @include('blog.partials.home-quick-links', ['hasMusic' => $hasMusic])
            @endif

            <form action="{{ route('home') }}" method="GET"
                  class="mx-auto mt-6 flex max-w-xl items-center gap-1.5 rounded-2xl bg-white p-1.5 shadow-xl shadow-indigo-950/20"
                  role="search">
                <label class="relative min-w-0 flex-1">
                    <span class="sr-only">搜索文章</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search" name="q" value="{{ $search }}" data-home-search
                           placeholder="搜索标题或正文… 按 / 快速聚焦"
                           class="w-full rounded-xl border-0 bg-transparent py-2.5 pl-9 pr-3 text-sm text-slate-800 outline-none placeholder:text-slate-400">
                </label>
                @if ($activeCategory)
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <button type="submit"
                        class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                    搜索
                </button>
            </form>
        </div>
    </header>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_18.5rem] lg:gap-10">
        <div class="min-w-0">
            @if ($featured)
                <article class="group mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-indigo-200 hover:shadow-md sm:mb-8">
                    <div class="flex flex-col lg:flex-row lg:items-stretch">
                        @if ($featured->coverUrl())
                            <a href="{{ route('posts.show', $featured) }}"
                               class="relative block w-full shrink-0 overflow-hidden bg-slate-100 aspect-[16/9] lg:w-[42%] lg:max-w-md lg:min-h-[12rem]">
                                <img src="{{ $featured->coverUrl() }}" alt="" width="800" height="450"
                                     class="absolute inset-0 h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            </a>
                        @endif

                        <div class="flex min-w-0 flex-1 flex-col justify-center p-5 sm:p-7">
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                                <span class="shrink-0 rounded-full bg-indigo-600 px-2.5 py-1 font-semibold text-white">最新推荐</span>
                                @if ($featured->category)
                                    <a href="{{ route('categories.show', $featured->category) }}"
                                       class="font-medium text-indigo-600 transition hover:text-indigo-700">
                                        {{ $featured->category->name }}
                                    </a>
                                @endif
                                <span class="whitespace-nowrap text-slate-400">{{ $featured->published_at?->format('Y-m-d') }}</span>
                                <span class="whitespace-nowrap text-slate-400">{{ number_format($featured->views) }} 阅读</span>
                            </div>

                            <h2 class="mt-3 text-lg font-bold leading-snug text-slate-900 sm:text-xl">
                                <a href="{{ route('posts.show', $featured) }}" class="transition group-hover:text-indigo-600">{{ $featured->title }}</a>
                            </h2>

                            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-500">
                                {{ $featured->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($featured->content), 160) }}
                            </p>

                            @if ($featured->tags->isNotEmpty())
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach ($featured->tags->take(5) as $tag)
                                        <a href="{{ route('tags.show', $tag) }}"
                                           class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                                            #{{ $tag->name }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            <a href="{{ route('posts.show', $featured) }}"
                               class="mt-4 inline-flex w-fit items-center gap-1 text-sm font-semibold text-indigo-600 transition hover:text-indigo-700">
                                阅读全文
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endif
            <nav class="sticky top-0 z-10 -mx-1 mb-5 flex items-center gap-2 overflow-x-auto rounded-2xl border border-slate-200/80 bg-white/90 px-3 py-2.5 backdrop-blur-md supports-[backdrop-filter]:bg-white/80 sm:static sm:mx-0 sm:overflow-visible sm:border-0 sm:bg-transparent sm:p-0 sm:backdrop-blur-none"
                 aria-label="按分类筛选文章">
                <a href="{{ route('home', array_filter(['q' => $search])) }}"
                   class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeCategory ? 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' : 'border-indigo-600 bg-indigo-600 text-white shadow-sm' }}">
                    全部
                </a>
                @foreach ($categories as $node)
                    <a href="{{ route('home', array_filter(['category' => $node['category']->id, 'q' => $search])) }}"
                       class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeCategory === $node['category']->id ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                        {{ $node['category']->name }}
                        <span class="ml-1 text-xs opacity-70">{{ $node['posts_total'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mb-4 flex items-baseline justify-between gap-3 border-b border-slate-200 pb-3">
                <h2 class="text-lg font-semibold text-slate-900">
                    @if ($search)
                        “{{ $search }}” 的搜索结果
                    @elseif ($activeCategoryName)
                        {{ $activeCategoryName }}
                    @else
                        最新文章
                    @endif
                </h2>
                <span class="shrink-0 text-sm tabular-nums text-slate-400">共 {{ $totalCount }} 篇</span>
            </div>

            @if ($posts->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-gradient-to-b from-white to-slate-50 px-6 py-16 text-center">
                    <p class="font-medium text-slate-600">暂时没有找到相关文章</p>
                    <p class="mt-1 text-sm text-slate-400">换个关键词或分类试试</p>
                    <a href="{{ route('home') }}" class="mt-4 inline-flex rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">返回全部文章</a>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($posts as $post)
                        @include('blog.partials.post-row', ['post' => $post])
                    @endforeach
                </div>

                <div class="mt-10">
                    {{ $posts->links() }}
                </div>
            @endif
        </div>

        @include('blog.partials.home-sidebar')
    </div>

    <x-blocks position="home_bottom" class="mt-12 space-y-4 break-words [&_img]:h-auto [&_img]:max-w-full [&_table]:block [&_table]:max-w-full [&_table]:overflow-x-auto" />
@endsection