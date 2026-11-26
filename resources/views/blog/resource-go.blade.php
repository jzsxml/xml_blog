@extends('layouts.site')

@section('title', '即将离开本站 · '.$resource->title)
@section('description', '资源网盘外链中转：'.$resource->providerLabel())

@push('head')
    <meta name="robots" content="noindex,follow">
@endpush

@section('content')
    <x-seo.breadcrumbs :items="[
        ['name' => '首页', 'url' => route('home')],
        ['name' => '资源', 'url' => route('resources.index')],
        ['name' => $resource->title, 'url' => route('resources.show', $resource)],
        ['name' => '网盘跳转'],
    ]" />

    <div class="mx-auto max-w-lg">
        <article class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
            <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 px-6 py-8 text-white sm:px-8">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-200/90">Netdisk Link</p>
                <h1 class="mt-2 text-xl font-bold sm:text-2xl">即将前往网盘获取资源</h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-300">
                    文件存放在第三方网盘，不在本博客服务器内。请自行核对文件来源与安全。
                </p>
            </div>

            <div class="p-6 sm:p-8">
                <div class="flex items-start gap-4">
                    <span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">
                        {{ $resource->iconLabel() }}
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-lg font-semibold text-slate-900">{{ $resource->title }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ $resource->providerLabel() }} · {{ $resource->sizeText() }}</p>
                        <p class="mt-2 break-all font-mono text-xs text-slate-500">{{ $targetUrl }}</p>
                        @if (filled($resource->description))
                            <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $resource->description }}</p>
                        @endif
                    </div>
                </div>

                <ul class="mt-6 space-y-2 rounded-xl border border-amber-100 bg-amber-50/80 px-4 py-3 text-sm text-amber-950/90">
                    <li class="flex gap-2"><span class="text-amber-600">·</span>网盘链接可能失效、需要提取码或登录第三方账号。</li>
                    <li class="flex gap-2"><span class="text-amber-600">·</span>请勿在不可信页面输入密码、验证码或安装不明程序。</li>
                    <li class="flex gap-2"><span class="text-amber-600">·</span>点击「继续访问」后才会离开本站并计入获取次数。</li>
                </ul>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <a href="{{ $confirmUrl }}"
                       rel="noopener nofollow"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                        继续访问
                        <span aria-hidden="true">↗</span>
                    </a>
                    <a href="{{ route('resources.show', $resource) }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-medium text-slate-600 transition hover:border-slate-300 hover:text-slate-900">
                        返回资源详情
                    </a>
                </div>
            </div>
        </article>
    </div>
@endsection