@extends('layouts.site')

@section('title', '首页')

@push('vite')
    @vite('resources/js/blog-home.js')
@endpush

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $posts])

    {{-- 站点标识：头像 + 昵称 + 标语 + 搜索，居中排布（星流动效见 resources/js/blog-home.js） --}}
    <section class="relative isolate mb-6 overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-500 to-violet-500 px-6 py-10 text-white shadow-lg sm:px-10 sm:py-12">
        <canvas data-home-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        {{-- 两团柔光，强化「隧道尽头」的纵深 --}}
        <div aria-hidden="true" class="pointer-events-none absolute top-1/2 -right-16 h-72 w-72 -translate-y-1/2 rounded-full bg-white/15 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-10 h-56 w-56 rounded-full bg-violet-300/20 blur-3xl"></div>

        @php
            $heroName = ($profile['name'] ?? '') !== '' ? $profile['name'] : $siteName;
            $heroAvatar = $profile['avatar'] ?? '';
        @endphp

        <div class="relative z-10 text-center">

            <h1 class="mt-4 text-2xl font-bold tracking-tight sm:text-3xl">{{ $heroName }}</h1>
            <span aria-hidden="true" class="mx-auto mt-2.5 block h-1 w-8 rounded-full bg-white/70"></span>

            {{-- 开场白：服务端给一组候选诗句，blog-home.js 随机取一句逐字打出、打完就定格；
                 不擦除、不轮播、不定时换稿，换文案只靠刷新页面 --}}
            @if (! empty($heroVerses))
                <p class="mt-3.5 min-h-[1.6em] text-center text-sm leading-relaxed text-indigo-50 sm:text-[15px]"
                   data-hero-typing
                   data-hero-typing-lines="{{ json_encode($heroVerses, JSON_UNESCAPED_UNICODE) }}">
                    <span class="hero-verse-text" data-hero-typing-text></span><span
                        aria-hidden="true"
                        class="hero-caret ml-0.5 inline-block h-[1em] w-[2px] translate-y-[0.15em] rounded-sm bg-indigo-50"></span>
                </p>
                {{-- 关掉脚本时至少还能看到一句（打字机由 JS 接管后这里不渲染） --}}
                <noscript>
                    <p class="mt-3.5 text-sm leading-relaxed text-indigo-50 sm:text-[15px]">{{ $heroVerses[0] }}</p>
                </noscript>
            @endif

            <form action="{{ route('home') }}" method="GET" class="mx-auto mt-6 flex max-w-lg items-center gap-1.5 rounded-2xl bg-white/95 p-1.5 shadow-lg">
                <input type="search" name="q" value="{{ $search }}" placeholder="搜索文章标题或内容…"
                       class="min-w-0 flex-1 rounded-xl border-0 bg-transparent px-3.5 py-2 text-sm text-slate-700 outline-none placeholder:text-slate-400">
                @if ($activeCategory)
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <button type="submit"
                        class="shrink-0 rounded-xl bg-slate-900/85 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                    搜索
                </button>
            </form>
        </div>
    </section>

    {{-- 精选文章：最新一篇（未筛选时才有，并已从下方列表里排除） --}}
    @if ($featured)
        <article class="group relative mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:border-indigo-200 hover:shadow-md sm:p-7">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                <span class="rounded-full bg-indigo-50 px-2.5 py-1 font-medium text-indigo-600">最新</span>

                @if ($featured->category)
                    <a href="{{ route('categories.show', $featured->category) }}"
                       class="font-semibold uppercase tracking-wider text-slate-500 transition hover:text-indigo-600">
                        {{ $featured->category->name }}
                    </a>
                @endif

                <span class="text-slate-400">{{ $featured->published_at?->format('Y-m-d') }}</span>
                <span class="text-slate-400">{{ $featured->views }} 次阅读</span>
            </div>

            <h2 class="mt-3 text-xl font-bold leading-snug text-slate-900 sm:text-2xl">
                <a href="{{ route('posts.show', $featured) }}" class="transition group-hover:text-indigo-600">{{ $featured->title }}</a>
            </h2>

            <p class="mt-3 line-clamp-3 text-sm leading-relaxed text-slate-500">
                {{ $featured->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($featured->content), 150) }}
            </p>

            @if ($featured->tags->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @foreach ($featured->tags->take(6) as $tag)
                        <a href="{{ route('tags.show', $tag) }}"
                           class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                            #{{ $tag->name }}
                        </a>
                    @endforeach
                </div>
            @endif
        </article>
    @endif

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_18rem] lg:gap-10">
        <div class="min-w-0">
            {{-- 分类筛选：窄屏横向滑动，避免换行占掉一屏 --}}
            <nav class="-mx-4 mb-6 flex items-center gap-2 overflow-x-auto px-4 pb-1 lg:mx-0 lg:flex-wrap lg:overflow-visible lg:px-0"
                 aria-label="按分类筛选文章">
                <a href="{{ route('home', array_filter(['q' => $search])) }}"
                   class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeCategory ? 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' : 'border-indigo-600 bg-indigo-600 text-white' }}">
                    全部
                </a>
                @foreach ($categories as $node)
                    <a href="{{ route('home', array_filter(['category' => $node['category']->id, 'q' => $search])) }}"
                       class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeCategory === $node['category']->id ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                        {{ $node['category']->name }}
                        <span class="ml-1 text-xs opacity-70">{{ $node['posts_total'] }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="mb-1 flex items-baseline justify-between gap-3 border-b border-slate-200 pb-3">
                <h2 class="text-lg font-semibold text-slate-900">
                    @if ($search)
                        “{{ $search }}” 的搜索结果
                    @elseif ($activeCategoryName)
                        {{ $activeCategoryName }}
                    @else
                        最新文章
                    @endif
                </h2>
                <span class="shrink-0 text-sm text-slate-400">共 {{ $totalCount }} 篇</span>
            </div>

            @if ($posts->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                    <p class="text-slate-500">暂时没有找到相关文章。</p>
                    <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">返回全部文章</a>
                </div>
            @else
                <div>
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

    <x-blocks position="home_bottom" class="mt-12 space-y-4" />
@endsection
