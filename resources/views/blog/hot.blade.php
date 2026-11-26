@extends('layouts.site')

@section('title', '热榜')
@section('description', '百度、知乎、抖音、B 站等平台的热榜聚合，支持按平台查看完整榜单。')

@push('vite')
    @vite('resources/js/blog-hot.js')
@endpush

@section('content')
    @include('blog.partials.hot-flash')

    <header class="relative isolate mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-rose-900 px-5 py-8 text-white sm:mb-8 sm:rounded-3xl sm:px-10 sm:py-10">
        {{-- 上升粒子：纯装饰动效，逻辑见 resources/js/blog-hot.js --}}
        <canvas data-hot-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        {{-- 两团柔和光晕，让粒子有“热浪”的底衬 --}}
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-10 h-64 w-64 rounded-full bg-rose-500/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-28 left-1/4 h-56 w-56 rounded-full bg-amber-500/15 blur-3xl"></div>

        <div class="relative z-10">
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm font-medium uppercase tracking-widest text-rose-200">Hot Lists</p>

                <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-300/30 bg-rose-500/15 px-2.5 py-1 text-[11px] font-medium text-rose-100 backdrop-blur">
                    <span class="relative flex h-1.5 w-1.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-300 opacity-75"></span>
                        <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-rose-200"></span>
                    </span>
                    实时更新
                    <span data-hot-clock class="font-mono tabular-nums text-rose-200/80">--:--:--</span>
                </span>
            </div>

            <h1 class="mt-3 text-2xl font-bold sm:text-3xl md:text-4xl">全网热榜</h1>

            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                聚合 {{ $platforms->count() }} 个平台、共 {{ $totalItems }} 条榜单内容，每个平台先展示部分条目，
                点「查看全部」可进入单平台完整榜单。
            </p>
            <p class="mt-3 text-xs text-slate-400">
                全站每 20 分钟自动采集；单平台可在详情页或下方卡片点「刷新」立即更新
            </p>
        </div>
    </header>

    @if ($platforms->isNotEmpty())
        <div class="mb-5 flex flex-wrap items-center gap-2 sm:mb-6">
            <a href="{{ route('hot.index') }}"
               class="shrink-0 whitespace-nowrap rounded-full border border-indigo-600 bg-indigo-600 px-3.5 py-1.5 text-sm font-medium text-white">
                全部平台
                <span class="ml-1 text-xs opacity-70">{{ $totalItems }}</span>
            </a>

            @foreach ($platforms as $platform)
                <a href="{{ $platform->url() }}"
                   class="shrink-0 whitespace-nowrap rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300">
                    {{ $platform->name }}
                    <span class="ml-1 text-xs opacity-70">{{ $platform->items_count }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($platforms->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center sm:px-6 sm:py-16">
            <p class="text-slate-500">还没有配置热榜平台，可在后台「热榜管理」中添加。</p>
            <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">返回首页</a>
        </div>
    @else
        <div class="grid gap-4 sm:gap-5 lg:grid-cols-2">
            @foreach ($platforms as $platform)
                <section class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                    <header class="flex items-center gap-2.5 sm:gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $platform->colorClass() }} text-sm font-bold text-white">
                            {{ $platform->iconLabel() }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <h2 class=" text-base font-semibold text-slate-900">{{ $platform->name }}</h2>
                            <p class="mt-0.5 text-xs text-slate-400">
                                更新于 {{ $platform->lastUpdatedAt()?->format('m-d H:i') ?? '—' }} · 共 {{ $platform->items_count }} 条
                            </p>
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                            @include('blog.partials.hot-refresh-form', [
                                'platform' => $platform,
                                'compact' => true,
                                'fromIndex' => true,
                                'platformFilter' => $activePlatform?->slug,
                                'manualRefreshCooldown' => $manualRefreshCooldown,
                            ])
                            <a href="{{ $platform->url() }}" class="whitespace-nowrap text-sm font-medium text-indigo-600 hover:underline">查看全部 →</a>
                        </div>
                    </header>

                    @if (filled($platform->description))
                        <p class="mt-3 text-xs leading-relaxed text-slate-400">{{ $platform->description }}</p>
                    @endif

                    <ol class="mt-4 flex-1 divide-y divide-slate-100">
                        @forelse ($platform->items as $item)
                            <li class="flex items-start gap-x-2.5 gap-y-1 py-2.5 sm:gap-x-3">
                                <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-lg text-xs font-semibold {{ $item->rankClass() }}">
                                    {{ $item->rank }}
                                </span>

                                {{-- wrap-break-word：长链接 / 长英文串强制换行，避免撑出卡片 --}}
                                <div class="min-w-0 flex-1 wrap-break-word">
                                    @if (filled($item->url))
                                        <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow"
                                           class="block text-sm leading-snug text-slate-700 transition hover:text-indigo-600">
                                            {{ $item->title }}
                                        </a>
                                    @else
                                        <span class="block text-sm leading-snug text-slate-700">{{ $item->title }}</span>
                                    @endif

                                    @if (filled($item->description))
                                        {{-- 手机端隐藏摘要，桌面端显示 --}}
                                        <p class="mt-0.5 hidden text-xs text-slate-400 sm:block">{{ $item->description }}</p>
                                    @endif
                                </div>

                                {{-- 标签与热度挤在同一行：行高恒为一行，避免有标签的行高于其它行、整列参差不齐；
                                     leading-none + py-px 让标签不会把行高撑大。 --}}
                                <div class="shrink-0 text-right">
                                    <p class="flex items-center justify-end gap-1.5 whitespace-nowrap text-[11px] leading-none text-slate-400">
                                        @if (filled($item->label))
                                            <span class="rounded px-1 py-px text-[10px] font-medium leading-none {{ $item->labelClass() }}">{{ $item->label }}</span>
                                        @endif
                                        <span class="tabular-nums">{{ $item->hotValueText() }}</span>
                                    </p>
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

    <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-4 text-sm leading-relaxed text-slate-500 sm:mt-10 sm:p-6">
        <h2 class="text-base font-semibold text-slate-900">关于热榜</h2>
        <ul class="mt-3 space-y-1.5">
            <li>· 全站每 20 分钟自动采集；「刷新」只更新当前平台，不影响其它榜单</li>
            <li>· 条目点击跳转到对应平台的搜索页或详情页。</li>
        </ul>
    </section>
@endsection
