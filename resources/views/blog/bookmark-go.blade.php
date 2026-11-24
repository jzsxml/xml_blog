@extends('layouts.site')

@section('title', '即将离开本站 · '.$bookmark->title)
@section('description', '收藏夹外链中转页：'.$bookmark->host())

@push('head')
    <meta name="robots" content="noindex,follow">
@endpush

@section('content')
    <x-seo.breadcrumbs :items="[
        ['name' => '首页', 'url' => route('home')],
        ['name' => '收藏夹', 'url' => route('bookmarks.index')],
        ['name' => '外链跳转'],
    ]" />

    <div class="mx-auto max-w-lg">
        <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
            <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-emerald-900 px-6 py-8 text-white sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-200/90">External Link</p>
                <h1 class="mt-2 text-xl font-bold sm:text-2xl">即将跳转到外部网站</h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-300">
                    你正在通过本站收藏夹的中转页离开。以下内容不在本博客维护范围内，请自行甄别安全与隐私。
                </p>
            </div>

            <div class="p-6 sm:p-8">
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $bookmark->iconColor() }} text-sm font-bold text-white">
                        {{ $bookmark->iconLabel() }}
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold text-slate-900">{{ $bookmark->title }}</h2>
                        <p class="mt-1 break-all font-mono text-xs text-slate-500">{{ $targetUrl }}</p>
                        @if ($bookmark->description)
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $bookmark->description }}</p>
                        @endif
                    </div>
                </div>

                <ul class="mt-6 space-y-2 rounded-xl border border-amber-100 bg-amber-50/80 px-4 py-3 text-sm text-amber-950/90">
                    <li class="flex gap-2"><span class="text-amber-600">·</span>目标站点可能要求登录、付费或下载安装程序。</li>
                    <li class="flex gap-2"><span class="text-amber-600">·</span>请勿在不可信页面输入银行卡、密码或验证码。</li>
                    <li class="flex gap-2"><span class="text-amber-600">·</span>点击「继续访问」后才会离开本站并计入访问次数。</li>
                </ul>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ $confirmUrl }}"
                       rel="noopener nofollow"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                        继续访问
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a href="{{ route('bookmarks.index') }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:text-slate-900">
                        返回收藏夹
                    </a>
                </div>
            </div>
        </article>
    </div>
@endsection