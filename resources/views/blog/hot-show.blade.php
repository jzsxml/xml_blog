@extends('layouts.site')

@section('title', $platform->name)
@section('description', $platform->description ?: ($platform->name . '榜单，共 ' . $items->total() . ' 条内容。'))

@section('content')
    <nav class="mb-4 flex flex-wrap items-center gap-2 text-sm text-slate-400">
        <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
        <span>/</span>
        <a href="{{ route('hot.index') }}" class="hover:text-indigo-600">热榜</a>
        <span>/</span>
        <span class="text-slate-500">{{ $platform->name }}</span>
    </nav>

    <header class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex items-start gap-4">
            <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-gradient-to-br {{ $platform->colorClass() }} text-lg font-bold text-white">
                {{ $platform->iconLabel() }}
            </span>

            <div class="min-w-0 flex-1">
                <h1 class="text-2xl font-bold leading-snug text-slate-900">{{ $platform->name }}</h1>

                <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-400">
                    <span>共 {{ $items->total() }} 条</span>
                    <span>·</span>
                    <span>更新于 {{ $platform->lastUpdatedAt()?->format('Y-m-d H:i') ?? '—' }}</span>
                    @if (filled($platform->source_url))
                        <span>·</span>
                        <a href="{{ $platform->source_url }}" target="_blank" rel="noopener nofollow"
                           class="font-mono text-indigo-500 hover:underline">数据来源</a>
                    @endif
                </p>

                @if (filled($platform->description))
                    <p class="mt-3 text-sm leading-relaxed text-slate-500">{{ $platform->description }}</p>
                @endif
            </div>
        </div>
    </header>

    @if ($platforms->count() > 1)
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <a href="{{ route('hot.index') }}"
               class="rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300">
                全部平台
            </a>

            @foreach ($platforms as $item)
                <a href="{{ $item->url() }}"
                   class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $item->id === $platform->id
                        ? 'border-indigo-600 bg-indigo-600 text-white'
                        : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                    {{ $item->name }}
                    <span class="ml-1 text-xs opacity-70">{{ $item->items_count }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">该平台暂时没有条目。</p>
            <a href="{{ route('hot.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">返回热榜首页</a>
        </div>
    @else
        <ol class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @foreach ($items as $item)
                <li class="flex items-start gap-4 px-5 py-4">
                    <span class="mt-0.5 grid h-7 w-7 shrink-0 place-items-center rounded-lg text-xs font-semibold {{ $item->rankClass() }}">
                        {{ $item->rank }}
                    </span>

                    <div class="min-w-0 flex-1">
                        @if (filled($item->url))
                            <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow"
                               class="text-sm font-medium leading-snug text-slate-800 transition hover:text-indigo-600 sm:text-base">
                                {{ $item->title }}
                            </a>
                        @else
                            <span class="text-sm font-medium leading-snug text-slate-800 sm:text-base">{{ $item->title }}</span>
                        @endif

                        @if (filled($item->description))
                            <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $item->description }}</p>
                        @endif

                        @if (filled($item->fetched_at))
                            <p class="mt-1 text-[11px] text-slate-400">抓取于 {{ $item->fetched_at->format('m-d H:i') }}</p>
                        @endif
                    </div>

                    <div class="shrink-0 text-right">
                        @if (filled($item->label))
                            <span class="rounded px-1.5 py-0.5 text-[11px] {{ $item->labelClass() }}">{{ $item->label }}</span>
                        @endif
                        <p class="mt-1 text-xs text-slate-400">{{ $item->hotValueText() }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="mt-10">
            {{ $items->links() }}
        </div>
    @endif
@endsection
