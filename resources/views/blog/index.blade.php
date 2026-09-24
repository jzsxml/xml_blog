@extends('layouts.site')

@section('title', '首页')

@push('vite')
    @vite('resources/js/blog-home.js')
@endpush

@section('content')
    <section class="relative isolate mb-10 overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-500 to-violet-500 px-6 py-12 text-white shadow-lg sm:px-10">
        {{-- 时空隧道星流：纯装饰动效，逻辑见 resources/js/blog-home.js --}}
        <canvas data-home-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        {{-- 中心偏右一团柔光，强化「隧道尽头」的纵深 --}}
        <div aria-hidden="true" class="pointer-events-none absolute top-1/2 -right-16 h-72 w-72 -translate-y-1/2 rounded-full bg-white/15 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-10 h-56 w-56 rounded-full bg-violet-300/20 blur-3xl"></div>

        <div class="relative z-10">
            <p class="text-sm font-medium uppercase tracking-widest text-indigo-100">Simple Blog</p>
            <h1 class="mt-3 text-3xl font-bold leading-tight sm:text-4xl">记录技术、生活与一点点思考</h1>
            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-indigo-50 sm:text-base">
                这是一个使用 Laravel 搭建的简单博客示例，包含前台展示与后台管理两部分。
            </p>

            <form action="{{ route('home') }}" method="GET" class="mt-8 flex max-w-xl gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="搜索文章标题或内容…"
                       class="w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm outline-none ring-1 ring-white/40 placeholder:text-slate-400 focus:ring-2 focus:ring-white">
                @if ($activeCategory)
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                <button type="submit"
                        class="shrink-0 rounded-xl bg-slate-900/85 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-900">
                    搜索
                </button>
            </form>
        </div>
    </section>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <a href="{{ route('home', array_filter(['q' => $search])) }}"
           class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeCategory ? 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' : 'border-indigo-600 bg-indigo-600 text-white' }}">
            全部
        </a>
        @foreach ($categories as $node)
            <a href="{{ route('home', array_filter(['category' => $node['category']->id, 'q' => $search])) }}"
               class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeCategory === $node['category']->id ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                {{ $node['category']->name }}
                <span class="ml-1 text-xs opacity-70">{{ $node['posts_total'] }}</span>
            </a>
        @endforeach
    </div>

    <div class="mb-5 flex items-baseline justify-between">
        <h2 class="text-lg font-semibold text-slate-900">
            @if ($search)
                “{{ $search }}” 的搜索结果
            @else
                最新文章
            @endif
        </h2>
        <span class="text-sm text-slate-400">共 {{ $posts->total() }} 篇</span>
    </div>

    @if ($posts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">暂时没有找到相关文章。</p>
            <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">返回全部文章</a>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                @include('blog.partials.post-card', ['post' => $post])
            @endforeach
        </div>

        <div class="mt-10">
            {{ $posts->links() }}
        </div>
    @endif

    <x-blocks position="home_bottom" class="mt-12 space-y-4" />
@endsection
