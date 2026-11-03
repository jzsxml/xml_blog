@extends('layouts.site')

@section('title', $resource->title)
@section('description', $resource->description ?: ($resource->plainContent(120) ?: $resource->title . ' 资源下载与介绍'))

@php
    $typeColors = [
        'pdf' => 'from-rose-500 to-orange-500',
        'archive' => 'from-amber-500 to-yellow-500',
        'app' => 'from-indigo-500 to-violet-500',
        'doc' => 'from-emerald-500 to-teal-500',
        'text' => 'from-slate-500 to-slate-700',
        'media' => 'from-violet-500 to-fuchsia-500',
        'netdisk' => 'from-sky-500 to-blue-500',
        'other' => 'from-slate-400 to-slate-600',
    ];

    $info = [
        '资源名称' => $resource->title,
        '资源类型' => $resource->typeLabel(),
        '获取方式' => $resource->isNetdisk() ? $resource->providerLabel() : '本站直链下载',
        '文件名' => $resource->original_name ?: '—',
        '文件大小' => $resource->sizeText(),
        '获取次数' => $resource->downloads . ' 次',
        '上传时间' => $resource->created_at?->format('Y-m-d H:i'),
        '更新时间' => $resource->updated_at?->format('Y-m-d H:i'),
    ];
@endphp

@section('content')
    <x-seo.breadcrumbs :items="[
        ['name' => '首页', 'url' => route('home')],
        ['name' => '资源下载', 'url' => route('resources.index')],
        ['name' => $resource->title],
    ]" />

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <article class="min-w-0">
            <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-start gap-4">
                    @if ($resource->coverUrl())
                        <img src="{{ $resource->coverUrl() }}" alt="{{ $resource->title }} 封面"
                             width="120" height="160" decoding="async"
                             class="hidden h-40 w-[7.5rem] shrink-0 rounded-xl border border-slate-100 object-cover shadow-sm sm:block">
                    @else
                        <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-gradient-to-br {{ $typeColors[$resource->typeKey()] ?? $typeColors['other'] }} text-xs font-bold text-white">
                            {{ $resource->iconLabel() }}
                        </span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <h1 class="text-2xl font-bold leading-snug text-slate-900">{{ $resource->title }}</h1>

                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-xs text-slate-400">
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-600">{{ $resource->typeLabel() }}</span>
                            <span class="rounded-full px-2.5 py-1 font-medium {{ $resource->isNetdisk() ? 'bg-sky-50 text-sky-600' : 'bg-emerald-50 text-emerald-600' }}">
                                {{ $resource->isNetdisk() ? $resource->providerLabel() : '本站直链' }}
                            </span>
                            <span>大小：{{ $resource->sizeText() }}</span>
                            <span>·</span>
                            <span>{{ $resource->downloads }} 次获取</span>
                            <span>·</span>
                            <span>更新于 {{ $resource->updated_at?->format('Y-m-d') }}</span>
                        </div>

                        @if ($resource->tags->isNotEmpty())
                            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                                @foreach ($resource->tags as $tag)
                                    <a href="{{ route('resources.index', ['tag' => $tag->slug]) }}"
                                       class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-600 transition hover:bg-indigo-100">
                                        #{{ $tag->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                @if ($resource->description)
                    <p class="mt-5 border-l-4 border-indigo-200 bg-indigo-50/60 px-5 py-4 text-sm leading-relaxed text-slate-600">
                        {{ $resource->description }}
                    </p>
                @endif

                @if ($resource->isNetdisk())
                    <div class="mt-6 rounded-2xl border border-sky-100 bg-sky-50/70 p-5">
                        <p class="text-sm font-medium text-sky-700">网盘获取</p>

                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div class="flex items-baseline justify-between gap-3 rounded-xl bg-white px-4 py-3">
                                <span class="text-xs text-slate-400">网盘</span>
                                <span class="text-sm font-medium text-slate-700">{{ $resource->providerLabel() }}</span>
                            </div>

                            <div class="flex items-baseline justify-between gap-3 rounded-xl bg-white px-4 py-3">
                                <span class="text-xs text-slate-400">提取码</span>
                                @if (filled($resource->netdisk_code))
                                    <span class="flex items-center gap-2">
                                        <code class="font-mono text-sm font-semibold text-slate-800">{{ $resource->netdisk_code }}</code>
                                        <button type="button" data-copy-text="{{ $resource->netdisk_code }}"
                                                class="text-xs font-medium text-sky-600 hover:underline">复制</button>
                                    </span>
                                @else
                                    <span class="text-sm text-slate-400">无需提取码</span>
                                @endif
                            </div>
                        </div>

                        @if (filled($resource->netdisk_tip))
                            <p class="mt-3 text-xs leading-relaxed text-sky-700">提示：{{ $resource->netdisk_tip }}</p>
                        @endif

                        <div class="mt-4 flex flex-wrap gap-2">
                            <a href="{{ route('resources.go', $resource) }}" rel="nofollow noopener" target="_blank" class="tool-btn">
                                前往 {{ $resource->providerLabel() }} 获取
                            </a>
                            <a href="{{ $resource->netdisk_url }}" rel="nofollow noopener" target="_blank" class="tool-btn-ghost">
                                直接打开链接
                            </a>
                        </div>

                        <p class="mt-2.5 break-all font-mono text-[11px] leading-relaxed text-slate-400">{{ $resource->netdisk_url }}</p>
                    </div>
                @else
                    <div class="mt-6 flex flex-wrap items-center gap-4 rounded-2xl border border-emerald-100 bg-emerald-50/60 p-5">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-emerald-700">本站直链下载</p>
                            <p class="mt-1 text-xs text-slate-500">
                                文件名：<span class="font-mono">{{ $resource->original_name }}</span>
                                <span class="mx-1.5 text-slate-300">·</span>{{ $resource->humanSize() }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($resource->isPdf())
                                <a href="{{ route('resources.preview', $resource) }}" target="_blank" rel="noopener"
                                   class="tool-btn">在线阅读</a>
                            @endif
                            <a href="{{ $resource->downloadUrl() }}" rel="nofollow" class="tool-btn">下载文件</a>
                        </div>
                    </div>
                @endif
            </header>

            @if ($resource->isPdf())
                <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
                        <h2 class="text-base font-semibold text-slate-900">在线阅读</h2>
                        <div class="flex items-center gap-4 text-xs">
                            <a href="{{ route('resources.preview', $resource) }}" target="_blank" rel="noopener"
                               class="font-medium text-indigo-600 hover:underline">新窗口打开 ↗</a>
                            <a href="{{ $resource->downloadUrl() }}" rel="nofollow"
                               class="font-medium text-slate-500 hover:text-indigo-600">下载 PDF</a>
                        </div>
                    </div>

                    <p class="border-b border-slate-100 px-5 py-2 text-xs text-slate-400 sm:hidden">
                        手机上内嵌阅读器受系统限制，建议点右上角「新窗口打开」查看。
                    </p>

                    <iframe src="{{ route('resources.preview', $resource) }}#view=FitH"
                            title="{{ $resource->title }} 在线阅读"
                            loading="lazy"
                            class="h-[70vh] min-h-[420px] w-full bg-slate-50"></iframe>
                </section>
            @endif

            @if (filled(trim(strip_tags((string) $resource->content))))
                <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">资源介绍</h2>
                    <div class="article-body mt-4">
                        {!! $resource->renderedContent() !!}
                    </div>
                </section>
            @endif

            <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">文件信息</h2>

                <div class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($info as $label => $value)
                        <div class="flex items-baseline justify-between gap-4 rounded-xl bg-slate-50 px-4 py-2.5">
                            <span class="shrink-0 text-xs text-slate-400">{{ $label }}</span>
                            <span class="break-all text-right text-sm text-slate-700">{{ $value ?: '—' }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        </article>

        <aside class="space-y-6">
            @if ($related->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">相关资源</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($related as $item)
                            <li>
                                <a href="{{ $item->detailUrl() }}" class="block leading-snug text-slate-600 transition hover:text-indigo-600">
                                    {{ $item->title }}
                                </a>
                                <span class="text-xs text-slate-400">{{ $item->providerLabel() }} · {{ $item->sizeText() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-5 text-xs leading-relaxed text-slate-500">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">获取说明</h2>
                <ul class="mt-3 space-y-1.5">
                    <li>· 网盘资源由第三方网盘提供，链接与提取码均来自站长的整理，如失效欢迎反馈。</li>
                    <li>· 资源仅供学习交流使用，请于下载后 24 小时内删除，勿用于商业用途。</li>
                </ul>
                <a href="{{ route('resources.index') }}" class="mt-4 inline-block font-medium text-indigo-600 hover:underline">
                    ← 返回资源列表
                </a>
            </div>
        </aside>
    </div>
@endsection
