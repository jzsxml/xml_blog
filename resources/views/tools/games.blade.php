@extends('layouts.site')

@section('title', '在线小游戏')
@section('description', '免费在线小游戏合集：2048、贪吃蛇、扫雷、记忆翻牌、井字棋、打地鼠，纯前端运行、无需登录，代码移植自开源项目 he-is-talha/html-css-javascript-games。')

@push('vite')
    @vite('resources/js/tools/games.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">游戏</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">在线小游戏</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            50 个经典小游戏，覆盖街机、棋类、解谜、纸牌、打字与反应类玩法。全部在浏览器本地运行，不联网、不上传数据，
            最高分保存在你自己的浏览器里；每个游戏单独分包，只加载你点开的那个。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-games class="space-y-5">
            <section class="rounded-2xl border border-slate-200 bg-slate-50 p-3 sm:p-4">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs text-slate-500">
                        共 50 个游戏 · <span data-game-meta>点游戏名切换，也可以用搜索框筛选</span>
                    </p>
                    <div class="flex items-center gap-2">
                        <input data-game-filter type="search" placeholder="搜索游戏名 / 编号…" autocomplete="off"
                               class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-600 outline-none transition focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100 sm:w-44">
                        <button type="button" data-game-clear class="tool-chip hidden gap-1">清空</button>
                    </div>
                </div>
                <div data-game-tabs class="flex flex-wrap gap-1.5"></div>
            </section>

            <section data-game-panel class="tool-card">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <h2 data-game-name class="text-lg font-semibold text-slate-900"></h2>
                        <p data-game-desc class="mt-1 text-sm text-slate-500"></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div data-game-tags class="flex flex-wrap gap-1.5"></div>
                        <select data-game-switch aria-label="在全屏中切换游戏" title="切换游戏"></select>
                        <button type="button" data-game-fullscreen class="tool-chip gap-1 whitespace-nowrap">
                            <span aria-hidden="true">⛶</span><span data-game-fullscreen-label>全屏</span>
                        </button>
                    </div>
                </div>

                <div data-game-stage class="mt-4"></div>

                <details class="mt-5 rounded-xl bg-slate-50 px-4 py-3">
                    <summary class="cursor-pointer text-sm font-medium text-slate-600">玩法说明</summary>
                    <ul data-game-how class="mt-2 list-disc space-y-1 pl-5 text-sm leading-relaxed text-slate-500"></ul>
                </details>
            </section>

            <section class="tool-card">
                <h2 class="tool-label">关于这些游戏</h2>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
                    全部 50 款游戏的玩法与核心逻辑移植自开源项目
                    <a href="https://github.com/he-is-talha/html-css-javascript-games" target="_blank" rel="noreferrer noopener"
                       class="text-indigo-600 underline">he-is-talha/html-css-javascript-games</a>
                    （MIT 许可）。本站把原仓库的 HTML / CSS / JS 改写成了 ES 模块并接入本站样式：保留原有玩法、难度参数与手感，
                    改掉了原实现里的若干问题（如 2048 的跨行合并与满盘死循环、贪吃蛇结束后刷新整页、各处 alert / prompt 提示），
                    图片素材统一换成本地绘制的图形或 emoji，猜单词的词表、打字素材与问答题库换成了本地内容，全程不联网。
                </p>
                <p class="mt-2 text-xs text-slate-400">
                    操作方式：方向键 / WASD / 空格 与鼠标、触屏均可用；手机端多数游戏支持在棋盘上滑动。
                    游戏按原仓库编号顺序排列，可用上方搜索框快速定位。
                </p>
            </section>
        </div>
    </div>
@endsection
