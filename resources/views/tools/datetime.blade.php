@extends('layouts.site')

@section('title', '日期时间工具')
@section('description', '在线日期时间工具：Cron 表达式解析与下次执行时间预测、世界时间与时区换算、在线秒表计时与计次、公历闰年判断与农历闰月查询。')

@push('vite')
    @vite('resources/js/tools/datetime.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">日期时间</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">日期时间工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">Cron 表达式解析、世界时间对照、秒表计时与闰年闰月查询。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="cron">Cron 表达式</button>
                <button type="button" class="tool-tab" data-tab="zone">世界时间</button>
                <button type="button" class="tool-tab" data-tab="stopwatch">在线秒表</button>
                <button type="button" class="tool-tab" data-tab="leap">闰年与闰月</button>
            </div>

            {{-- Cron --}}
            <div data-panel="cron" class="space-y-5">
                <section class="tool-card">
                    <label for="cron-input" class="tool-label">Cron 表达式（分 时 日 月 周）</label>
                    <input id="cron-input" class="tool-input mt-2 font-mono" value="0 9 * * 1-5" placeholder="例如 */5 * * * * 或 0 3 * * 0">

                    <div id="cron-presets" class="mt-3 flex flex-wrap gap-2"></div>

                    <div id="cron-summary" class="mt-4"></div>
                    <div id="cron-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">字段解析</h2>
                    <div id="cron-fields" class="mt-3 overflow-x-auto"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">接下来 8 次执行时间</h2>
                        <button type="button" class="tool-chip" data-copy="#cron-output">复制</button>
                    </div>
                    <div id="cron-next" class="mt-3 space-y-2"></div>
                    <pre id="cron-output" data-output class="tool-output mt-3 hidden"></pre>
                    <p class="tool-hint">按本地时区计算，未考虑任务实际执行耗时与服务器时区差异。</p>
                </section>
            </div>

            {{-- 世界时间 --}}
            <div data-panel="zone" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">世界时间对照</h2>
                        <span id="zone-local" class="text-xs text-slate-400"></span>
                    </div>
                    <div id="zone-table" class="mt-3 overflow-x-auto"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">时区换算</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="zone-time" class="tool-label">时间</label>
                            <input id="zone-time" type="datetime-local" class="tool-input">
                        </div>
                        <div>
                            <label for="zone-from" class="tool-label">源时区</label>
                            <select id="zone-from" class="tool-select w-full"></select>
                        </div>
                        <div>
                            <label for="zone-to" class="tool-label">目标时区</label>
                            <select id="zone-to" class="tool-select w-full"></select>
                        </div>
                    </div>
                    <div id="zone-result" class="mt-4 space-y-2"></div>
                    <div id="zone-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 秒表 --}}
            <div data-panel="stopwatch" class="hidden space-y-5">
                <section class="tool-card">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Stopwatch</p>
                    <p id="sw-display" class="mt-2 font-mono text-4xl font-bold tabular-nums text-slate-900 sm:text-5xl">00:00.00</p>
                    <p id="sw-hint" class="tool-hint">按空格键也可以开始 / 暂停</p>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" id="sw-toggle" class="tool-btn">开始</button>
                        <button type="button" id="sw-lap" class="tool-btn-ghost">计次</button>
                        <button type="button" id="sw-reset" class="tool-btn-ghost">重置</button>
                    </div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">计次记录</h2>
                        <button type="button" class="tool-chip" data-copy="#sw-output">复制</button>
                    </div>
                    <div id="sw-laps" class="mt-3 space-y-1.5 text-sm text-slate-600"></div>
                    <pre id="sw-output" data-output class="tool-output mt-3 hidden"></pre>
                </section>
            </div>

            {{-- 闰年与闰月 --}}
            <div data-panel="leap" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="leap-year" class="tool-label">公历年份</label>
                            <input id="leap-year" type="number" min="1" max="9999" class="tool-input w-32">
                        </div>
                        <button type="button" id="leap-run" class="tool-btn">判断</button>
                    </div>
                    <div id="leap-result" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4"></div>
                    <div id="leap-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <label for="lunar-year" class="tool-label">农历年份</label>
                            <input id="lunar-year" type="number" min="1900" max="2100" class="tool-input w-32">
                        </div>
                        <div>
                            <label for="lunar-span" class="tool-label">向后查询年数</label>
                            <input id="lunar-span" type="number" min="1" max="100" class="tool-input w-32" value="12">
                        </div>
                        <button type="button" id="lunar-run" class="tool-btn">查询闰月</button>
                    </div>
                    <div id="lunar-result" class="mt-4"></div>
                    <div id="lunar-status" class="mt-3 hidden"></div>
                </section>
            </div>
        </div>
    </div>
@endsection
