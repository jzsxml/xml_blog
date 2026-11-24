@extends('layouts.site')

@section('title', '音乐盒')
@section('description', '站内音乐盒，边听歌边浏览，切换页面也不会中断播放。')

@push('vite')
    @vite('resources/js/blog-music.js')
@endpush

@section('content')
    <header class="relative isolate mb-6 overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-indigo-950 to-violet-900 px-5 py-8 text-white shadow-sm sm:mb-8 sm:rounded-3xl sm:px-10 sm:py-10">
        <canvas data-music-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full opacity-90"></canvas>

        <div aria-hidden="true" class="pointer-events-none absolute -top-20 right-0 h-56 w-56 rounded-full bg-indigo-500/30 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/4 h-48 w-48 rounded-full bg-violet-500/20 blur-3xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-200/90 sm:text-sm">Music Box</p>

                <h1 class="mt-3 text-2xl font-bold tracking-tight sm:text-3xl md:text-4xl">音乐盒</h1>

                <p class="mt-3 text-sm leading-relaxed text-slate-300 sm:text-base">
                    精选曲目，左下角播放器常驻；切换页面时播放不中断，进度与循环模式都会记住。
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 backdrop-blur">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M9 18V6.6l9-1.6v10.9a3 3 0 1 1-2-2.83V7.7l-5 .9V16a3 3 0 1 1-2-2.83z"/>
                        </svg>
                        {{ $tracks->count() }} 首
                    </span>

                    @if ($totalDuration > 0)
                        <span class="rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs text-slate-300">
                            总时长 {{ intdiv($totalDuration, 60) }} 分钟
                        </span>
                    @endif

                    @if ($totalPlays > 0)
                        <span class="rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs text-slate-300">
                            累计播放 {{ number_format($totalPlays) }} 次
                        </span>
                    @endif
                </div>
            </div>

            @if ($tracks->isNotEmpty())
                <button type="button" data-music-play-all
                        class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-2xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 shadow-lg shadow-indigo-950/30 transition hover:bg-indigo-50 sm:w-auto">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/>
                    </svg>
                    播放全部
                </button>
            @endif
        </div>
    </header>

  {{-- 搜索 + 标签 --}}
    <div class="sticky top-0 z-20 -mx-1 mb-4 rounded-2xl border border-slate-200/80 bg-white/90 p-4 shadow-sm backdrop-blur-md supports-[backdrop-filter]:bg-white/75 sm:static sm:mx-0 sm:bg-white">
        <form action="{{ route('music.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            @if ($tag !== '')
                <input type="hidden" name="tag" value="{{ $tag }}">
            @endif

            <label class="relative min-w-0 flex-1 sm:max-w-sm">
                <span class="sr-only">搜索曲目或歌手</span>
                <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"/>
                    <path d="m21 21-4.3-4.3"/>
                </svg>
                <input type="search" name="q" value="{{ $search }}" placeholder="搜索曲目或歌手…"
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/80 py-2.5 pl-9 pr-3.5 text-sm outline-none transition focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100">
            </label>

            <button type="submit" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                搜索
            </button>

            @if ($search !== '' || $tag !== '')
                <a href="{{ route('music.index') }}"
                   class="rounded-xl border border-slate-200 px-3 py-2.5 text-sm text-slate-500 transition hover:border-slate-300 hover:text-slate-700">
                    重置
                </a>
            @endif
        </form>

        @if ($tags !== [])
            <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-3">
                <span class="mr-1 text-[11px] font-medium uppercase tracking-wide text-slate-400">标签</span>
                <a href="{{ route('music.index', array_filter(['q' => $search])) }}"
                   class="rounded-full px-3 py-1 text-xs font-medium transition {{ $tag === '' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                    全部
                </a>
                @foreach ($tags as $name => $count)
                    <a href="{{ route('music.index', array_filter(['q' => $search, 'tag' => $name])) }}"
                       class="rounded-full px-3 py-1 text-xs font-medium transition {{ $tag === $name ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                        {{ $name }}
                        <span class="{{ $tag === $name ? 'opacity-80' : 'text-slate-400' }}">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if ($tracks->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-gradient-to-b from-white to-slate-50 px-6 py-16 text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-indigo-50 text-indigo-500">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M9 18V6.6l9-1.6v10.9a3 3 0 1 1-2-2.83V7.7l-5 .9V16a3 3 0 1 1-2-2.83z"/>
                </svg>
            </div>
            <p class="mt-4 text-sm font-medium text-slate-600">
                @if ($search !== '' || $tag !== '')
                    没有找到匹配的曲目
                @else
                    还没有曲目
                @endif
            </p>
            <p class="mt-1 text-sm text-slate-400">
                @if ($search !== '' || $tag !== '')
                    试试其它关键词或标签，或点「重置」查看全部。
                @else
                    在后台「音乐盒 → 添加曲目」上传音频即可展示在这里。
                @endif
            </p>
        </div>
    @else
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-1" role="list">
            @foreach ($tracks as $index => $track)
                <article role="listitem"
                         class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-indigo-200 hover:shadow-md sm:gap-4 sm:p-4"
                         data-music-row="{{ $track->id }}">
                    <span class="hidden w-7 shrink-0 text-center text-xs font-semibold tabular-nums text-slate-300 sm:block lg:w-8"
                          aria-hidden="true">{{ $index + 1 }}</span>

                    <button type="button" data-music-play="{{ $track->id }}" data-music-cover
                            class="relative grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100 ring-0 ring-indigo-500/80 transition group-hover:scale-[1.02] sm:h-16 sm:w-16"
                            aria-label="播放 {{ $track->title }}">
                        @if ($track->coverUrl() !== '')
                            <img src="{{ $track->coverUrl() }}" alt="" width="64" height="64"
                                 loading="lazy" decoding="async" class="h-full w-full object-cover">
                        @else
                            <svg class="h-6 w-6 text-slate-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M9 18V6.6l9-1.6v10.9a3 3 0 1 1-2-2.83V7.7l-5 .9V16a3 3 0 1 1-2-2.83z"/>
                            </svg>
                        @endif

                        <span data-music-cover-overlay
                              class="absolute inset-0 flex items-center justify-center bg-slate-900/40 opacity-0 transition group-hover:opacity-100">
                            <svg data-music-icon-play class="h-7 w-7 text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/>
                            </svg>
                            <svg data-music-icon-pause class="hidden h-7 w-7 text-white" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M7 5h3.5v14H7V5zm6.5 0H17v14h-3.5V5z"/>
                            </svg>
                        </span>

                        <span data-music-now-playing
                              class="absolute right-1 top-1 hidden items-end gap-0.5 rounded-md bg-indigo-600 px-1 py-0.5">
                            <span class="h-2 w-0.5 animate-pulse rounded-full bg-white"></span>
                            <span class="h-3 w-0.5 animate-pulse rounded-full bg-white [animation-delay:120ms]"></span>
                            <span class="h-1.5 w-0.5 animate-pulse rounded-full bg-white [animation-delay:220ms]"></span>
                        </span>
                    </button>

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="truncate text-sm font-semibold text-slate-800 sm:text-base">{{ $track->title }}</h2>
                            <span data-music-badge
                                  class="hidden shrink-0 rounded-full bg-indigo-100 px-2 py-0.5 text-[10px] font-medium text-indigo-700">
                                正在播放
                            </span>
                        </div>
                        <p class="mt-0.5 truncate text-xs text-slate-500">
                            {{ $track->artist !== '' ? $track->artist : '未知歌手' }}
                            @if ($track->durationText() !== '')
                                <span class="text-slate-300">·</span> {{ $track->durationText() }}
                            @endif
                        </p>

                        @if (filled($track->description))
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-400 sm:line-clamp-1">{{ $track->description }}</p>
                        @endif

                        @if ($track->tagsArray() !== [])
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ($track->tagsArray() as $tagName)
                                    <a href="{{ route('music.index', array_filter(['tag' => $tagName])) }}"
                                       class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                                        #{{ $tagName }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex shrink-0 flex-col items-end gap-2 sm:flex-row sm:items-center">
                        <span class="flex items-center gap-1 text-[11px] text-slate-400" title="播放量">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/>
                            </svg>
                            <span data-music-plays="{{ $track->id }}">{{ $track->playCountText() }}</span>
                        </span>

                        <div class="flex items-center gap-1">
                            <button type="button" data-music-play="{{ $track->id }}"
                                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700 sm:text-sm">
                                <span data-music-label>播放</span>
                            </button>
                            <a href="{{ $track->audioUrl() }}" download="{{ $track->title }}"
                               class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600"
                               title="下载"
                               aria-label="下载 {{ $track->title }}">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 21h14"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <p class="mt-5 rounded-xl border border-slate-100 bg-slate-50/80 px-4 py-3 text-xs leading-relaxed text-slate-500">
            <span class="font-medium text-slate-600">提示：</span>
            空格键播放 / 暂停；<kbd class="rounded border border-slate-200 bg-white px-1 py-0.5 font-mono text-[10px]">Alt</kbd>
            + 方向键切换曲目。播放器在左下角，可随时展开调节进度与音量。
        </p>
    @endif
@endsection