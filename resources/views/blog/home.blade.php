@extends('layouts.site')

@section('title', '首页')
@section('description', '个人博客首页：精选文章与站点导航入口。')

@push('vite')
    @vite('resources/js/blog-home.js')
@endpush

@section('content')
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

            @if ($heroBio !== '')
                <p class="mx-auto mt-2 max-w-lg text-sm leading-relaxed text-indigo-100/95 sm:text-[15px]">{{ $heroBio }}</p>
            @endif

            @if (! empty($heroVerses))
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

            @include('blog.partials.home-quick-links', ['hasMusic' => $hasMusic])

            <form action="{{ route('posts.index') }}" method="GET"
                  class="mx-auto mt-6 flex max-w-xl items-center gap-1.5 rounded-2xl bg-white p-1.5 shadow-xl shadow-indigo-950/20"
                  role="search">
                <label class="relative min-w-0 flex-1">
                    <span class="sr-only">搜索文章</span>
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search" name="q" value="" data-home-search
                           placeholder="搜索标题或正文… 按 / 快速聚焦"
                           class="w-full rounded-xl border-0 bg-transparent py-2.5 pl-9 pr-3 text-sm text-slate-800 outline-none placeholder:text-slate-400">
                </label>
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
                <article class="group mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-indigo-200 hover:shadow-md">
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
                                <span class="shrink-0 rounded-full bg-indigo-600 px-2.5 py-1 font-semibold text-white">站长推荐</span>
                                @if ($featured->category)
                                    <a href="{{ route('categories.show', $featured->category) }}"
                                       class="font-medium text-indigo-600 transition hover:text-indigo-700">
                                        {{ $featured->category->name }}
                                    </a>
                                @endif
                                <span class="whitespace-nowrap text-slate-400">{{ $featured->published_at?->format('Y-m-d') }}</span>
                            </div>

                            <h2 class="mt-3 text-lg font-bold leading-snug text-slate-900 sm:text-xl">
                                <a href="{{ route('posts.show', $featured) }}" class="transition group-hover:text-indigo-600">{{ $featured->title }}</a>
                            </h2>

                            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-500">
                                {{ $featured->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($featured->content), 160) }}
                            </p>

                            <a href="{{ route('posts.show', $featured) }}"
                               class="mt-4 inline-flex w-fit items-center gap-1 text-sm font-semibold text-indigo-600 transition hover:text-indigo-700">
                                阅读全文
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endif

            <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
                <div class="flex min-w-0 flex-wrap items-center gap-x-4 gap-y-2">
                    <h2 class="text-lg font-semibold text-slate-900">最新文章</h2>
                    <a href="{{ route('posts.index') }}" class="text-sm font-medium text-indigo-600 transition hover:text-indigo-700">
                        进入文章栏目 →
                    </a>
                </div>
                @include('blog.partials.post-list-view-toggle')
            </div>

            @if ($latestPosts->isEmpty())
                <small class="block rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-6 py-12 text-center text-slate-500">
                    还没有发布文章。
                </small>
            @else
                @include('blog.partials.post-list-dual', ['posts' => $latestPosts, 'showCategory' => true])

                <p class="mt-6 text-center">
                    <a href="{{ route('posts.index') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-5 py-2.5 text-sm font-semibold text-indigo-700 transition hover:border-indigo-300 hover:bg-indigo-100">
                        查看全部 {{ $stats['posts'] }} 篇文章
                    </a>
                </p>
            @endif
        </div>

        @include('blog.partials.home-sidebar', ['activeCategory' => null, 'hotPreview' => $hotPreview ?? null])
    </div>

    <x-blocks position="home_bottom" class="mt-12 space-y-4 break-words [&_img]:h-auto [&_img]:max-w-full [&_table]:block [&_table]:max-w-full [&_table]:overflow-x-auto" />
@endsection