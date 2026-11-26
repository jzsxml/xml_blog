@extends('layouts.site')

@push('vite')
    @vite('resources/js/blog-hot.js')
@endpush

@section('title', $platform->name)
@section('description', $platform->description ?: ($platform->name . '榜单，共 ' . $items->total() . ' 条内容。'))

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $items])
    @include('blog.partials.hot-flash')

    <x-seo.breadcrumbs :items="[
        ['name' => '首页', 'url' => route('home')],
        ['name' => '热榜', 'url' => route('hot.index')],
        ['name' => $platform->name],
    ]" />

    <header class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:mb-6 sm:p-6">
        <div class="flex items-start gap-3 sm:gap-4">
            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br {{ $platform->colorClass() }} text-base font-bold text-white sm:h-14 sm:w-14 sm:text-lg">
                {{ $platform->iconLabel() }}
            </span>

            <div class="min-w-0 flex-1">
                <h1 class="text-xl font-bold leading-snug text-slate-900 sm:text-2xl">{{ $platform->name }}</h1>

                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-2 text-xs text-slate-400">
                    <span>共 {{ $items->total() }} 条</span>
                    <span>·</span>
                    <span>更新于 {{ $platform->lastUpdatedAt()?->format('Y-m-d H:i') ?? '—' }}</span>
                    @if (filled($platform->source_url))
                        <span>·</span>
                        <a href="{{ $platform->source_url }}" target="_blank" rel="noopener nofollow"
                           class="font-mono text-indigo-500 hover:underline">数据来源</a>
                    @endif
                    <span class="hidden sm:inline">·</span>
                    @include('blog.partials.hot-refresh-form', [
                        'platform' => $platform,
                        'manualRefreshCooldown' => $manualRefreshCooldown,
                    ])
                </div>

                @if (filled($platform->description))
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">{{ $platform->description }}</p>
                @endif
            </div>
        </div>
    </header>

    @if ($platforms->count() > 1)
        <div class="mb-5 flex flex-wrap items-center gap-2 sm:mb-6">
            <a href="{{ route('hot.index') }}"
               class="shrink-0 whitespace-nowrap rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300">
                全部平台
            </a>

            @foreach ($platforms as $item)
                <a href="{{ $item->url() }}"
                   class="shrink-0 whitespace-nowrap rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $item->id === $platform->id
                        ? 'border-indigo-600 bg-indigo-600 text-white'
                        : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                    {{ $item->name }}
                    <span class="ml-1 text-xs opacity-70">{{ $item->items_count }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center sm:px-6 sm:py-16">
            <p class="text-slate-500">该平台暂时没有条目。</p>
            <a href="{{ route('hot.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">返回热榜首页</a>
        </div>
    @else
        <ol class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @foreach ($items as $item)
                <li class="flex items-start gap-x-3 gap-y-1 px-4 py-3.5 sm:gap-x-4 sm:px-5 sm:py-4">
                    <span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-lg text-xs font-semibold sm:h-7 sm:w-7 {{ $item->rankClass() }}">
                        {{ $item->rank }}
                    </span>

                    {{-- wrap-break-word：标题/摘要里出现长链接、长英文串时也强制换行，避免撑出容器 --}}
                    <div class="min-w-0 flex-1 wrap-break-word">
                        @if (filled($item->url))
                            <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow"
                               class="block text-sm font-medium leading-snug text-slate-800 transition hover:text-indigo-600 sm:text-base">
                                {{ $item->title }}
                            </a>
                        @else
                            <span class="block text-sm font-medium leading-snug text-slate-800 sm:text-base">{{ $item->title }}</span>
                        @endif

                        @if (filled($item->description))
                            {{-- 手机端隐藏摘要，桌面端显示 --}}
                            <p class="mt-1 hidden text-xs leading-relaxed text-slate-500 sm:block">{{ $item->description }}</p>
                        @endif

                        @if (filled($item->fetched_at))
                            <p class="mt-1 text-[11px] text-slate-400">抓取于 {{ $item->fetched_at->format('m-d H:i') }}</p>
                        @endif
                    </div>

                    {{-- 标签与热度挤在同一行：行高恒为一行，避免有标签的行高于其它行、整列参差不齐；
                         leading-none + py-px 让标签不会把行高撑大。 --}}
                    <div class="shrink-0 text-right">
                        <p class="flex items-center justify-end gap-1.5 whitespace-nowrap text-[11px] leading-none text-slate-400 sm:text-xs">
                            @if (filled($item->label))
                                <span class="rounded px-1 py-px text-[10px] font-medium leading-none {{ $item->labelClass() }}">{{ $item->label }}</span>
                            @endif
                            <span class="tabular-nums">{{ $item->hotValueText() }}</span>
                        </p>
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="mt-10">
            {{ $items->links() }}
        </div>
    @endif
@endsection
