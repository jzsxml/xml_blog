@extends('layouts.site')

@section('title', '热榜')
@section('description', '百度、知乎、抖音、B 站等平台的热榜聚合，支持按平台查看完整榜单。')

@push('vite')
    @vite('resources/js/blog-hot.js')
@endpush

@section('content')
    <header class="relative isolate mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-rose-900 px-6 py-10 text-white sm:px-10">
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

            <h1 class="mt-3 text-3xl font-bold sm:text-4xl">全网热榜</h1>

            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                聚合 {{ $platforms->count() }} 个平台、共 {{ $totalItems }} 条榜单内容，每个平台先展示前 {{ $previewItems }} 条，
                点「查看全部」可进入单平台完整榜单。
            </p>
            <p class="mt-3 text-xs text-slate-400">
                榜单每 10 分钟自动采集一次：百度、抖音开箱可用；微博、知乎、B 站接口有风控，
                在服务器 <code>.env</code> 配置登录 Cookie 后一并启用；其余平台仍由后台「热榜管理」手工维护。
            </p>
        </div>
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
            <li>· 榜单每 10 分钟自动采集一次：百度、抖音开箱可用；微博 / 知乎 / B 站接口有风控，在服务器 <code>.env</code> 配置登录 Cookie 后自动启用，未配置时会跳过且不影响已有榜单。</li>
            <li>· 采集按平台条目 ID 幂等更新排名、热度与标签；抓取失败只记日志、保留原榜单，不会把页面清空。</li>
            <li>· 其余平台可在后台「热榜管理」中手工维护，支持自由添加。</li>
            <li>· 条目点击跳转到对应平台的搜索页或详情页。</li>
        </ul>
    </section>
@endsection
