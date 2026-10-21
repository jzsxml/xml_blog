@extends('layouts.site')

@section('title', '收藏夹')
@section('description', '常用网站、开发文档与工具的收藏整理，可按标签筛选查阅。')

@push('vite')
    @vite('resources/js/blog-bookmarks.js')
@endpush

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $bookmarks])

    <header class="relative isolate mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-900 px-6 py-10 text-white sm:px-10">
        {{-- 漂浮萤光粒子：纯装饰动效，逻辑见 resources/js/blog-bookmarks.js --}}
        <canvas data-bookmarks-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        {{-- 两团柔和光晕，衬出「发现新东西」的清新感 --}}
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-10 h-64 w-64 rounded-full bg-emerald-500/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-28 left-1/4 h-56 w-56 rounded-full bg-teal-400/15 blur-3xl"></div>

        <div class="relative z-10">
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm font-medium uppercase tracking-widest text-emerald-200">Bookmarks</p>

                <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-300/30 bg-emerald-500/15 px-2.5 py-1 text-[11px] font-medium text-emerald-100 backdrop-blur">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-300 opacity-75"></span>
                        <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-200"></span>
                    </span>
                    持续收录
                    <span class="text-emerald-200/80">{{ $bookmarks->total() }} 个站点</span>
                </span>
            </div>

            <h1 class="mt-3 text-3xl font-bold sm:text-4xl">收藏夹</h1>

            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                平时常看的网站、文档与工具都收在这里，当前共 {{ $bookmarks->total() }} 条，累计访问 {{ $totalClicks }} 次。
                点击卡片标题或「访问站点」会在新窗口打开对应站点。
            </p>

            <form action="{{ route('bookmarks.index') }}" method="GET" class="mt-8 flex max-w-xl gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="搜索名称、简介或网址…"
                       class="w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm outline-none ring-1 ring-white/40 placeholder:text-slate-400 focus:ring-2 focus:ring-white">
                @if ($activeTag)
                    <input type="hidden" name="tag" value="{{ $activeTag->slug }}">
                @endif
                <button type="submit"
                        class="shrink-0 rounded-xl bg-slate-900/85 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-900">
                    搜索
                </button>
            </form>
        </div>
    </header>

    @if ($tags->isNotEmpty())
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <span class="mr-0.5 text-xs font-semibold uppercase tracking-wider text-slate-400">标签</span>

            <a href="{{ route('bookmarks.index', array_filter(['q' => $search])) }}"
               class="rounded-full border px-3 py-1 text-xs font-medium transition {{ $activeTag ? 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' : 'border-indigo-600 bg-indigo-600 text-white' }}">
                全部标签
                <span class="ml-0.5 opacity-70">{{ $tags->sum('bookmarks_count') }}</span>
            </a>

            @foreach ($tags as $tag)
                <a href="{{ route('bookmarks.index', array_filter(['tag' => $tag->slug, 'q' => $search])) }}"
                   class="rounded-full border px-3 py-1 text-xs font-medium transition {{ $activeTag?->id === $tag->id ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                    {{ $tag->name }}
                    <span class="ml-0.5 opacity-70">{{ $tag->bookmarks_count }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($activeTag)
        <p class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <span>正在查看标签「<span class="font-medium text-slate-700">{{ $activeTag->name }}</span>」下的收藏，共 {{ $bookmarks->total() }} 条。</span>
            <a href="{{ route('bookmarks.index', array_filter(['q' => $search])) }}"
               class="font-medium text-indigo-600 hover:underline">清除标签筛选</a>
        </p>
    @endif

    @if ($bookmarks->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">没有找到符合条件的收藏。</p>
            <a href="{{ route('bookmarks.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">查看全部收藏</a>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($bookmarks as $bookmark)
                <article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $bookmark->iconColor() }} text-sm font-bold text-white">
                            {{ $bookmark->iconLabel() }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <h2 class="text-base font-semibold leading-snug text-slate-900">
                                <a href="{{ $bookmark->goUrl() }}" target="_blank" rel="noopener nofollow"
                                   class="transition hover:text-indigo-600">{{ $bookmark->title }}</a>
                            </h2>
                            <p class="mt-0.5 truncate font-mono text-xs text-slate-400">{{ $bookmark->host() }}</p>
                        </div>
                    </div>

                    <p class="mt-3 flex-1 text-sm leading-relaxed text-slate-500">
                        {{ $bookmark->description ?: '暂无简介' }}
                    </p>

                    @if ($bookmark->tags->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($bookmark->tags as $tag)
                                <a href="{{ route('bookmarks.index', ['tag' => $tag->slug]) }}"
                                   class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-medium text-indigo-600 transition hover:bg-indigo-100">
                                    #{{ $tag->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-4 flex items-center justify-between gap-3">
                        <span class="text-xs text-slate-400">{{ $bookmark->clicks }} 次访问</span>
                        <a href="{{ $bookmark->goUrl() }}" target="_blank" rel="noopener nofollow" class="tool-btn-ghost">访问站点 ↗</a>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-10">
            {{ $bookmarks->links() }}
        </div>
    @endif

    <section class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 text-sm leading-relaxed text-slate-500">
        <h2 class="text-base font-semibold text-slate-900">关于收藏夹</h2>
        <ul class="mt-3 space-y-1.5">
            <li>· 点击后会先经过本站跳转地址，仅用于统计访问次数，不会收集其他信息。</li>
            <li>· 外部站点的内容由对应网站提供，请自行甄别，涉及账号与付费操作时请注意安全。</li>
        </ul>
    </section>
@endsection
