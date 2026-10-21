@extends('layouts.site')

@section('title', '页面不存在')
@section('description', '这个地址没有对应的内容，可能是链接已改动、文章已下线，或者地址输错了。')

@section('content')
    @php
        // 404 也给出可点的入口，别让访客走投无路；查询失败时静默降级为空列表
        try {
            $latestPosts = \App\Models\Post::published()->latest('published_at')->take(5)->get(['title', 'slug']);
        } catch (\Throwable) {
            $latestPosts = collect();
        }
    @endphp

    <div class="mx-auto max-w-2xl py-8 text-center sm:py-14">
        <p class="text-6xl font-black tracking-tighter text-indigo-600 sm:text-7xl">404</p>

        <h1 class="mt-5 text-2xl font-bold text-slate-900 sm:text-3xl">这个页面不存在</h1>

        <p class="mt-3 text-sm leading-relaxed text-slate-500">
            地址可能已经改动，或者这篇文章已经下线。可以回到首页继续逛逛，也可以从下面的最新文章里找找看。
        </p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('home') }}"
               class="inline-flex items-center justify-center rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                返回首页
            </a>
            <a href="{{ route('resources.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">
                资源下载
            </a>
            <a href="{{ route('tools.index') }}"
               class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">
                在线工具
            </a>
        </div>

        @if ($latestPosts->isNotEmpty())
            <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 text-left">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">最新文章</h2>
                <ul class="mt-4 space-y-2.5">
                    @foreach ($latestPosts as $item)
                        <li>
                            <a href="{{ route('posts.show', $item) }}"
                               class="block truncate text-sm text-slate-600 transition hover:text-indigo-600">
                                {{ $item->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
