@extends('layouts.site')

@section('title', '音乐盒')
@section('description', '站内音乐盒，边听歌边浏览，切换页面也不会中断播放。')

@push('vite')
    @vite('resources/js/blog-music.js')
@endpush

@section('content')
    <div class="relative isolate overflow-hidden rounded-2xl border border-slate-200 bg-gradient-to-br from-indigo-50 via-white to-violet-50 px-6 py-8 shadow-sm">
        {{-- 随音乐律动的频谱与上升音符（真实音频驱动）：逻辑见 resources/js/blog-music.js --}}
        <canvas data-music-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">音乐盒</h1>
                <p class="mt-1.5 text-sm text-slate-500">
                    共 {{ $tracks->count() }} 首
                    @if ($totalDuration > 0)
                        · 总时长 {{ intdiv($totalDuration, 60) }} 分钟
                    @endif
                    · 开始播放后切到任意页面都会继续播放
                </p>
            </div>

            @if ($tracks->isNotEmpty())
                <button type="button" data-music-play-all
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/>
                    </svg>
                    播放全部
                </button>
            @endif
        </div>
    </div>

    {{-- 搜索 + 标签筛选 --}}
    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form action="{{ route('music.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            @if ($tag !== '')
                <input type="hidden" name="tag" value="{{ $tag }}">
            @endif

            <div class="relative min-w-0 flex-1 sm:max-w-xs">
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="搜索曲目或歌手…"
                       class="w-full rounded-xl border border-slate-200 bg-white py-2 pl-9 pr-3.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                搜索
            </button>

            @if ($search !== '' || $tag !== '')
                <a href="{{ route('music.index') }}" class="text-sm text-slate-400 transition hover:text-slate-600">重置</a>
            @endif
        </form>

        @if ($tags !== [])
            <div class="mt-3 flex flex-wrap items-center gap-1.5">
                <a href="{{ route('music.index', array_filter(['q' => $search])) }}"
                   class="rounded-full px-3 py-1 text-xs font-medium transition {{ $tag === '' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    全部
                </a>
                @foreach ($tags as $name => $count)
                    <a href="{{ route('music.index', array_filter(['q' => $search, 'tag' => $name])) }}"
                       class="rounded-full px-3 py-1 text-xs font-medium transition {{ $tag === $name ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $name }}
                        <span class="{{ $tag === $name ? 'opacity-75' : 'text-slate-400' }}">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if ($tracks->isEmpty())
        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center text-sm text-slate-400">
            @if ($search !== '' || $tag !== '')
                没有找到匹配的曲目，试试其它关键词或标签。
            @else
                还没有曲目，去后台「音乐盒 → 添加曲目」上传音频吧。
            @endif
        </div>
    @else
        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <ul class="divide-y divide-slate-100">
                @foreach ($tracks as $index => $track)
                    <li class="flex items-center gap-4 px-5 py-4 transition hover:bg-slate-50/70"
                        data-music-row="{{ $track->id }}">
                        <button type="button" data-music-play="{{ $track->id }}"
                                class="group grid h-12 w-12 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 transition hover:bg-indigo-600"
                                aria-label="播放 {{ $track->title }}">
                            @if ($track->coverUrl() !== '')
                                <img src="{{ $track->coverUrl() }}" alt="" width="48" height="48"
                                     loading="lazy" decoding="async" class="h-full w-full object-cover">
                            @else
                                <svg class="h-5 w-5 text-slate-400 transition group-hover:text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/>
                                </svg>
                            @endif
                        </button>

                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-slate-800">{{ $track->title }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-400">
                                {{ $track->artist !== '' ? $track->artist : '未知歌手' }}
                                @if ($track->durationText() !== '')
                                    · {{ $track->durationText() }}
                                @endif
                            </p>
                            @if (filled($track->description))
                                <p class="mt-1 truncate text-xs text-slate-400">{{ $track->description }}</p>
                            @endif
                            @if ($track->tagsArray() !== [])
                                <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                    @foreach ($track->tagsArray() as $tagName)
                                        <a href="{{ route('music.index', array_filter(['tag' => $tagName])) }}"
                                           class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                                            #{{ $tagName }}
                                        </a>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="flex shrink-0 items-center gap-3 text-xs">
                            <span class="flex items-center gap-1 text-slate-400" title="播放量">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/>
                                </svg>
                                <span data-music-plays="{{ $track->id }}">{{ $track->playCountText() }}</span>
                            </span>
                            <button type="button" data-music-play="{{ $track->id }}"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">
                                <span data-music-label>播放</span>
                            </button>
                            <a href="{{ $track->audioUrl() }}" download="{{ $track->title }}"
                               class="text-slate-400 transition hover:text-indigo-600">下载</a>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <p class="mt-4 text-xs leading-relaxed text-slate-400">
            播放器固定在左下角：点击封面或「播放」即开始播放；切换到其它页面时播放器会自动收成迷你条并继续播放，
            点击迷你条可重新展开完整面板（进度、音量、循环模式与播放位置都会记住）。
        </p>
    @endif
@endsection
