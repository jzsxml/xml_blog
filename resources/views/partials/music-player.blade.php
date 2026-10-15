{{-- 音乐盒播放器：常驻左下角，切换页面时自动收成迷你条并继续播放。

     这段是「按需加载」的片段：首屏不渲染，由 /music/player 在用户点播放时返回，
     前端插入 DOM 后再执行 music-player.js。歌单由控制器传入。 --}}
@php $musicTracks = $musicTracks ?? []; @endphp

@if ($musicTracks !== [])
    <script type="application/json" id="music-box-tracks">@json($musicTracks)</script>

    <div id="music-box" class="fixed bottom-5 left-5 z-40 flex flex-col items-start gap-3" data-mb data-mb-mode="hidden">
        <audio id="mb-audio" preload="metadata"></audio>

        {{-- 入口按钮：未播放时只显示这一个按钮 --}}
        <button type="button" data-mb-open
                class="flex items-center gap-2 rounded-full bg-white px-4 py-2.5 text-sm font-medium text-slate-600 shadow-lg shadow-slate-900/10 ring-1 ring-slate-200 transition hover:text-indigo-600">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M9 18V6.6l9-1.6v10.9a3 3 0 1 1-2-2.83V7.7l-5 .9V16a3 3 0 1 1-2-2.83z"/>
            </svg>
            音乐盒
        </button>

        {{-- 迷你条：播放中切页后默认显示这个 --}}
        <div data-mb-mini class="hidden w-[21rem] max-w-[calc(100vw-2.5rem)] select-none rounded-2xl bg-white p-2.5 shadow-xl shadow-slate-900/10 ring-1 ring-slate-200">
            <div class="flex items-center gap-2.5">
                {{-- 拖动手柄：按住可把整个播放器拖到任意位置，双击回到左下角 --}}
                <span data-mb-drag role="button" tabindex="0" aria-label="拖动移动播放器"
                      title="按住拖动可移动播放器，双击回到左下角"
                      class="-ml-1 grid h-10 w-4 shrink-0 cursor-move touch-none place-items-center rounded-lg text-slate-300 transition hover:bg-slate-100 hover:text-slate-500">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M9 5h2v2H9V5zm4 0h2v2h-2V5zM9 11h2v2H9v-2zm4 0h2v2h-2v-2zm-4 6h2v2H9v-2zm4 0h2v2h-2v-2z"/>
                    </svg>
                </span>

                <button type="button" data-mb-expand class="relative grid h-10 w-10 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100" aria-label="展开播放器">
                    <img data-mb-mini-cover src="" alt="" class="hidden h-full w-full object-cover">
                    <svg data-mb-mini-placeholder class="h-4 w-4 text-slate-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M9 18V6.6l9-1.6v10.9a3 3 0 1 1-2-2.83V7.7l-5 .9V16a3 3 0 1 1-2-2.83z"/>
                    </svg>
                    <span data-mb-spin class="absolute hidden h-3 w-3 animate-spin rounded-full border-2 border-indigo-500 border-t-transparent"></span>
                </button>

                <div class="min-w-0 flex-1">
                    <p data-mb-mini-title class="truncate text-sm font-medium text-slate-800">未播放</p>
                    <p data-mb-mini-artist class="truncate text-xs text-slate-400">点击展开选择曲目</p>
                </div>

                <div class="flex shrink-0 items-center gap-0.5">
                    <button type="button" data-mb-minimize-mini class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="最小化">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 10l5 5 5-5z"/></svg>
                    </button>
                    <button type="button" data-mb-close-mini class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="关闭播放器">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
            </div>

            {{-- 传输控制：上一首 / 播放 / 下一首 --}}
            <div class="mt-1 flex items-center justify-center gap-1">
                <button type="button" data-mb-prev class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="上一首">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 6h2v12H7V6zm11 0v12l-7-6 7-6z"/></svg>
                </button>
                <button type="button" data-mb-play class="rounded-lg p-1.5 text-slate-600 transition hover:bg-slate-100" aria-label="播放 / 暂停">
                    <svg data-mb-icon-play class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/></svg>
                    <svg data-mb-icon-pause class="hidden h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h3.5v14H7V5zm6.5 0H17v14h-3.5V5z"/></svg>
                </button>
                <button type="button" data-mb-next class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="下一首">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15 6h2v12h-2V6zM6 6l7 6-7 6V6z"/></svg>
                </button>
            </div>

            {{-- 时间轴：显示当前时间 / 总时长，点击或拖动可跳转 --}}
            <div class="mt-2 flex items-center gap-2 text-[10px] tabular-nums text-slate-400">
                <span data-mb-mini-current>00:00</span>
                <div data-mb-mini-seek data-mb-nodrag role="slider" tabindex="0" aria-label="播放进度"
                     title="点击或拖动可跳转进度"
                     class="relative h-1.5 flex-1 cursor-pointer touch-none rounded-full bg-slate-200">
                    <div data-mb-mini-progress class="pointer-events-none absolute inset-y-0 left-0 w-0 rounded-full bg-indigo-500"></div>
                    <div data-mb-mini-knob class="pointer-events-none absolute top-1/2 left-0 h-2.5 w-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full bg-white shadow ring-2 ring-indigo-500"></div>
                </div>
                <span data-mb-mini-duration>00:00</span>
            </div>

            {{-- 控制条：播放模式（列表循环 / 单曲循环 / 随机）+ 音量 --}}
            <div class="mt-2 flex items-center gap-2 px-0.5">
                <button type="button" data-mb-loop data-mb-loop-mode="list"
                        class="flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-medium text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600"
                        aria-label="播放模式">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M7 7h10v3.5l4-3.5v8l-4-3.5V17H7v-3.5l-4 3.5v-8l4 3.5V7zm0 5.5V13h10v-.5L10.5 10 7 12.5z"/>
                    </svg>
                    <span data-mb-loop-label>列表循环</span>
                </button>

                <div class="ml-auto flex items-center gap-1.5">
                    <button type="button" data-mb-mute class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="静音">
                        <svg data-mb-icon-volume class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M4 9h3l4-4v14l-4-4H4V9zm10.5-.6a4.5 4.5 0 0 1 0 7.2l-1-1.3a3 3 0 0 0 0-4.6l1-1.3z"/>
                        </svg>
                        <svg data-mb-icon-muted class="hidden h-4 w-4 text-rose-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M4 9h3l4-4v14l-4-4H4V9zm16 .8-1.4-1.4L15.8 11 13 8.2l-1.4 1.4L14.4 13l-2.8 2.8L13 17.2 15.8 15l2.8 2.8 1.4-1.4L17.2 13l2.8-3.2z"/>
                        </svg>
                    </button>

                    <input type="range" data-mb-volume min="0" max="100" value="80"
                           class="h-1 w-20 cursor-pointer appearance-none rounded-full bg-slate-200 accent-indigo-600">
                </div>
            </div>
        </div>

        {{-- 极简态：只显示歌名与播放状态，点击展开为迷你条 --}}
        <div data-mb-minimal class="hidden select-none rounded-full bg-white px-3 py-2 shadow-xl shadow-slate-900/10 ring-1 ring-slate-200">
            <div class="flex items-center gap-2">
                <span data-mb-drag role="button" tabindex="0" aria-label="拖动移动播放器"
                      title="按住拖动可移动播放器，双击回到左下角"
                      class="grid h-7 w-4 shrink-0 cursor-move touch-none place-items-center rounded text-slate-300 transition hover:bg-slate-100 hover:text-slate-500">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M9 5h2v2H9V5zm4 0h2v2h-2V5zM9 11h2v2H9v-2zm4 0h2v2h-2v-2zm-4 6h2v2H9v-2zm4 0h2v2h-2v-2z"/>
                    </svg>
                </span>

                <button type="button" data-mb-expand-mini class="flex min-w-0 items-center gap-2 text-left" aria-label="展开播放器">
                    <span class="grid h-4 w-4 shrink-0 place-items-center text-indigo-500">
                        <svg data-mb-minimal-play class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/>
                        </svg>
                        <svg data-mb-minimal-pause class="hidden h-3.5 w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M7 5h3.5v14H7V5zm6.5 0H17v14h-3.5V5z"/>
                        </svg>
                    </span>
                    <span data-mb-minimal-title class="max-w-[10rem] truncate text-xs font-medium text-slate-700">未播放</span>
                </button>

                <button type="button" data-mb-close-mini class="rounded-lg p-0.5 text-slate-300 transition hover:bg-slate-100 hover:text-slate-500" aria-label="关闭播放器">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
        </div>

        {{-- 完整面板 --}}
        <div data-mb-panel class="hidden max-h-[calc(100vh-2.5rem)] w-[22rem] max-w-[calc(100vw-2.5rem)] overflow-y-auto rounded-2xl bg-white p-4 shadow-2xl shadow-slate-900/15 ring-1 ring-slate-200">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="grid h-14 w-14 shrink-0 place-items-center overflow-hidden rounded-xl bg-slate-100">
                        <img data-mb-cover src="" alt="" class="hidden h-full w-full object-cover">
                        <svg data-mb-cover-placeholder class="h-6 w-6 text-slate-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M9 18V6.6l9-1.6v10.9a3 3 0 1 1-2-2.83V7.7l-5 .9V16a3 3 0 1 1-2-2.83z"/>
                        </svg>
                    </div>

                    <div class="min-w-0">
                        <p data-mb-title class="truncate text-sm font-semibold text-slate-800">未选择曲目</p>
                        <p data-mb-artist class="truncate text-xs text-slate-400">从下方列表挑一首</p>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-1">
                    <button type="button" data-mb-minimize class="rounded-lg px-2 py-1 text-xs text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="最小化">收起</button>
                    <button type="button" data-mb-close class="rounded-lg px-2 py-1 text-lg leading-none text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="关闭播放器">&times;</button>
                </div>
            </div>

            {{-- 进度 --}}
            <div class="mt-4 flex items-center gap-2 text-[11px] tabular-nums text-slate-400">
                <span data-mb-current>00:00</span>
                <input type="range" data-mb-seek min="0" max="1000" value="0" step="1"
                       class="h-1 flex-1 cursor-pointer appearance-none rounded-full bg-slate-200 accent-indigo-600">
                <span data-mb-duration>00:00</span>
            </div>

            {{-- 主控制 --}}
            <div class="mt-3 flex items-center justify-between">
                <button type="button" data-mb-shuffle class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600" aria-label="随机播放">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M17 3l4 4-4 4V8h-2.2c-.9 0-1.7.4-2.2 1.2l-1.1 1.6-1.6-2.3.7-1C11.5 6.3 13 5.6 14.7 5.6H17V3zM3 7h3.3c1.7 0 3.2.9 4.1 2.3l4.2 6.1c.5.8 1.3 1.2 2.2 1.2H21v2h-4.2c-1.7 0-3.2-.9-4.1-2.3L8.5 10.2C8 9.4 7.2 9 6.3 9H3V7zm14 10l4 4-4 4v-3h-1.8c-.6 0-1.2-.2-1.6-.6l.9 1.3.7-1c.5-.8 1.3-1.2 2.2-1.2H17v-3zM3 15h3.3c1.7 0 3.2.9 4.1 2.3l.5.7-1.6 1.1-.5-.7C8.3 17.6 7.5 17 6.6 17H3v-2z"/>
                    </svg>
                </button>

                <div class="flex items-center gap-1.5">
                    <button type="button" data-mb-prev class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700" aria-label="上一首">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 6h2v12H7V6zm11 0v12l-7-6 7-6z"/></svg>
                    </button>

                    <button type="button" data-mb-play class="grid h-11 w-11 place-items-center rounded-full bg-indigo-600 text-white shadow-lg shadow-indigo-600/25 transition hover:bg-indigo-700" aria-label="播放 / 暂停">
                        <svg data-mb-icon-play class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.14v13.72a1 1 0 0 0 1.54.84l10.3-6.86a1 1 0 0 0 0-1.68L9.54 4.3A1 1 0 0 0 8 5.14z"/></svg>
                        <svg data-mb-icon-pause class="hidden h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5h3.5v14H7V5zm6.5 0H17v14h-3.5V5z"/></svg>
                    </button>

                    <button type="button" data-mb-next class="rounded-lg p-2 text-slate-500 transition hover:bg-slate-100 hover:text-slate-700" aria-label="下一首">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M15 6h2v12h-2V6zM6 6l7 6-7 6V6z"/></svg>
                    </button>
                </div>

                <button type="button" data-mb-loop class="rounded-lg px-2 py-1.5 text-[11px] font-medium text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600" data-mb-loop-mode="list" aria-label="循环模式">
                    <span data-mb-loop-label>列表循环</span>
                </button>
            </div>

            {{-- 音量 --}}
            <div class="mt-3 flex items-center gap-2">
                <button type="button" data-mb-mute class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600" aria-label="静音">
                    <svg data-mb-icon-volume class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M4 9h3l4-4v14l-4-4H4V9zm10.5-.6a4.5 4.5 0 0 1 0 7.2l-1-1.3a3 3 0 0 0 0-4.6l1-1.3z"/>
                    </svg>
                    <svg data-mb-icon-muted class="hidden h-4 w-4 text-rose-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M4 9h3l4-4v14l-4-4H4V9zm16 .8-1.4-1.4L15.8 11 13 8.2l-1.4 1.4L14.4 13l-2.8 2.8L13 17.2 15.8 15l2.8 2.8 1.4-1.4L17.2 13l2.8-3.2z"/>
                    </svg>
                </button>

                <input type="range" data-mb-volume min="0" max="100" value="80"
                       class="h-1 flex-1 cursor-pointer appearance-none rounded-full bg-slate-200 accent-indigo-600">

                <span data-mb-rate class="rounded-lg px-1.5 py-0.5 text-[11px] font-medium text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600" role="button" tabindex="0" aria-label="播放倍速">1.0×</span>
            </div>

            {{-- 播放列表 --}}
            <div class="mt-3 border-t border-slate-100 pt-3">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-medium text-slate-500">播放列表</p>
                    <button type="button" data-mb-play-all class="text-xs text-indigo-600 transition hover:underline">播放全部</button>
                </div>

                <ul data-mb-list class="mt-2 max-h-56 space-y-1 overflow-y-auto pr-1">
                    @foreach ($musicTracks as $index => $track)
                        <li>
                            <button type="button" data-mb-track="{{ $track['id'] }}"
                                    class="flex w-full items-center gap-2.5 rounded-xl px-2 py-1.5 text-left transition hover:bg-slate-100">
                                <span class="w-5 shrink-0 text-center text-[11px] tabular-nums text-slate-400" data-mb-track-index>{{ $index + 1 }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-xs font-medium text-slate-700">{{ $track['title'] }}</span>
                                    <span class="block truncate text-[11px] text-slate-400">{{ $track['artist'] !== '' ? $track['artist'] : '未知歌手' }}</span>
                                </span>
                                <span class="shrink-0 text-[11px] tabular-nums text-slate-300">{{ $track['duration_text'] }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
