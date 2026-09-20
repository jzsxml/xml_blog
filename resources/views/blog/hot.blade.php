@extends('layouts.site')

@section('title', '热榜')
@section('description', '百度、知乎、抖音、B 站等平台的热榜聚合，支持按平台查看完整榜单。')

@section('content')
    <header class="mb-8 rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-rose-900 px-6 py-10 text-white sm:px-10">
        <p class="text-sm font-medium uppercase tracking-widest text-rose-200">Hot Lists</p>
        <h1 class="mt-3 text-3xl font-bold sm:text-4xl">全网热榜</h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
            聚合 {{ $platforms->count() }} 个平台、共 {{ $totalItems }} 条榜单内容，每个平台先展示前 {{ $previewItems }} 条，
            点「查看全部」可进入单平台完整榜单。
        </p>
        <p class="mt-3 text-xs text-slate-400">
            当前为演示数据：平台与条目在后台「热榜管理」中维护，自动采集功能计划单独开发。
        </p>
    </header>

    @if ($platforms->isNotEmpty())
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('hot.index') }}"
               class="rounded-full border border-indigo-600 bg-indigo-600 px-3.5 py-1.5 text-sm font-medium text-white">
                全部平台
                <span class="ml-1 text-xs opacity-70">{{ $totalItems }}</span>
            </a>

            @foreach ($platforms as $platform)
                <a href="{{ $platform->url() }}"
                   class="rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300">
                    {{ $platform->name }}
                    <span class="ml-1 text-xs opacity-70">{{ $platform->items_count }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($platforms->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">还没有配置热榜平台，可在后台「热榜管理」中添加。</p>
            <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">返回首页</a>
        </div>
    @else
        <div class="grid gap-5 lg:grid-cols-2">
            @foreach ($platforms as $platform)
                <section class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <header class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $platform->colorClass() }} text-sm font-bold text-white">
                            {{ $platform->iconLabel() }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-base font-semibold text-slate-900">{{ $platform->name }}</h2>
                            <p class="mt-0.5 text-xs text-slate-400">
                                更新于 {{ $platform->lastUpdatedAt()?->format('m-d H:i') ?? '—' }} · 共 {{ $platform->items_count }} 条
                            </p>
                        </div>

                        <a href="{{ $platform->url() }}" class="shrink-0 text-sm font-medium text-indigo-600 hover:underline">查看全部 →</a>
                    </header>

                    @if (filled($platform->description))
                        <p class="mt-3 text-xs leading-relaxed text-slate-400">{{ $platform->description }}</p>
                    @endif

                    <ol class="mt-4 flex-1 divide-y divide-slate-100">
                        @forelse ($platform->items as $item)
                            <li class="flex items-start gap-3 py-2.5">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-lg text-xs font-semibold {{ $item->rankClass() }}">
                                    {{ $item->rank }}
                                </span>

                                <div class="min-w-0 flex-1">
                                    @if (filled($item->url))
                                        <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow"
                                           class="block text-sm leading-snug text-slate-700 transition hover:text-indigo-600">
                                            {{ $item->title }}
                                        </a>
                                    @else
                                        <span class="block text-sm leading-snug text-slate-700">{{ $item->title }}</span>
                                    @endif

                                    @if (filled($item->description))
                                        <p class="mt-0.5 truncate text-xs text-slate-400">{{ $item->description }}</p>
                                    @endif
                                </div>

                                <div class="shrink-0 text-right">
                                    @if (filled($item->label))
                                        <span class="rounded px-1.5 py-0.5 text-[11px] {{ $item->labelClass() }}">{{ $item->label }}</span>
                                    @endif
                                    <p class="mt-1 text-[11px] text-slate-400">{{ $item->hotValueText() }}</p>
                                </div>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-slate-400">该平台暂无条目</li>
                        @endforelse
                    </ol>
                </section>
            @endforeach
        </div>
    @endif

    <section class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 text-sm leading-relaxed text-slate-500">
        <h2 class="text-base font-semibold text-slate-900">关于热榜</h2>
        <ul class="mt-3 space-y-1.5">
            <li>· 榜单由站长在后台「热榜管理」中维护，支持百度、知乎、抖音、B 站等平台自由添加。</li>
            <li>· 当前展示的是演示数据，自动采集功能计划单独开发：平台表已预留来源地址与同步时间，条目表已预留平台条目 ID 与抓取时间。</li>
            <li>· 条目可点击跳转对应平台（演示数据的链接为占位地址）。</li>
        </ul>
    </section>
@endsection
