@extends('layouts.site')

@section('title', '万年历')
@section('description', '公历农历对照日历，查询农历、干支、生肖、节气、星座、宜忌与法定节假日，并支持日期相差、日期加减与农历公历互转。')

@push('vite')
    @vite('resources/js/tools/calendar.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">万年历</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">万年历</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            公历农历对照、节气节日、干支宜忌，以及日期计算与农历互转；全部在浏览器本地完成，不上传任何数据。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="inline-flex gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="calendar">日历</button>
                <button type="button" class="tool-tab" data-tab="query">日期查询</button>
                <button type="button" class="tool-tab" data-tab="calc">日期计算</button>
            </div>

            {{-- 日历 --}}
            <div data-panel="calendar">
                <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                    <section class="tool-card space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <button type="button" data-cal-prev class="tool-btn-ghost tool-btn-sm">‹ 上月</button>
                                <button type="button" data-cal-next class="tool-btn-ghost tool-btn-sm">下月 ›</button>
                                <button type="button" data-cal-today class="tool-chip">今天</button>
                            </div>

                            <div class="flex items-center gap-2">
                                <select data-cal-year class="tool-select"></select>
                                <select data-cal-month class="tool-select"></select>
                            </div>
                        </div>

                        <p class="text-xs text-slate-400" data-cal-summary></p>

                        <div class="grid grid-cols-7 gap-1 text-center text-xs font-semibold text-slate-400">
                            @foreach (['日', '一', '二', '三', '四', '五', '六'] as $index => $label)
                                <div class="{{ $index === 0 || $index === 6 ? 'text-rose-400' : '' }}">{{ $label }}</div>
                            @endforeach
                        </div>

                        <div data-cal-grid class="grid grid-cols-7 gap-1"></div>

                        <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-400">
                            <span class="inline-flex items-center gap-1"><span class="inline-block h-2 w-2 rounded-full bg-indigo-500"></span>今天</span>
                            <span class="inline-flex items-center gap-1"><span class="rounded bg-rose-50 px-1 text-rose-500">休</span>节假日</span>
                            <span class="inline-flex items-center gap-1"><span class="rounded bg-slate-100 px-1 text-slate-500">班</span>调休上班</span>
                            <span class="inline-flex items-center gap-1"><span class="text-emerald-600">节气</span>／<span class="text-indigo-600">节日</span></span>
                        </div>
                    </section>

                    <div class="space-y-5">
                        <section class="tool-card">
                            <div class="flex items-baseline justify-between gap-2">
                                <h2 class="text-sm font-semibold text-slate-800">当日详情</h2>
                                <span data-cal-badge class="text-[11px] text-slate-400"></span>
                            </div>
                            <div data-day-detail class="mt-3"></div>
                        </section>

                        <section class="tool-card">
                            <div class="flex items-baseline justify-between gap-2">
                                <h2 class="text-sm font-semibold text-slate-800">二十四节气</h2>
                                <span data-jieqi-year class="text-[11px] text-slate-400"></span>
                            </div>
                            <div data-jieqi-list class="mt-3 grid grid-cols-2 gap-1.5 text-xs"></div>
                        </section>
                    </div>
                </div>
            </div>

            {{-- 日期查询 --}}
            <div data-panel="query" class="hidden">
                <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                    <section class="tool-card space-y-4">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-2">
                                <label for="cq-date" class="tool-label">日期</label>
                                <input id="cq-date" type="date" class="tool-input">
                            </div>

                            <div>
                                <label for="cq-time" class="tool-label">时间（算时辰）</label>
                                <input id="cq-time" type="time" value="12:00" class="tool-input">
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-btn" data-query-run>查询</button>
                            <button type="button" class="tool-chip" data-query-today>今天</button>
                            <button type="button" class="tool-chip" data-query-shift="-1">前一天</button>
                            <button type="button" class="tool-chip" data-query-shift="1">后一天</button>
                        </div>

                        <p class="tool-hint">宜忌、冲煞、吉神方位等传统黄历内容仅供参考，请勿用于决策。</p>
                    </section>

                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <h2 class="text-sm font-semibold text-slate-800">查询结果</h2>
                            <span data-query-badge class="text-[11px] text-slate-400"></span>
                        </div>
                        <div data-query-detail class="mt-3"></div>
                    </section>
                </div>
            </div>

            {{-- 日期计算 --}}
            <div data-panel="calc" class="hidden space-y-5">
                <div class="grid gap-5 lg:grid-cols-2">
                    <section class="tool-card space-y-4">
                        <h2 class="text-sm font-semibold text-slate-800">两个日期相差</h2>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="cc-from" class="tool-label">起始日期</label>
                                <input id="cc-from" type="date" class="tool-input">
                            </div>
                            <div>
                                <label for="cc-to" class="tool-label">结束日期</label>
                                <input id="cc-to" type="date" class="tool-input">
                            </div>
                        </div>

                        <button type="button" class="tool-btn" data-calc-diff>计算相差</button>

                        <div data-calc-diff-result class="hidden space-y-1 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600"></div>
                    </section>

                    <section class="tool-card space-y-4">
                        <h2 class="text-sm font-semibold text-slate-800">日期加减</h2>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-3">
                                <label for="ca-base" class="tool-label">起始日期</label>
                                <input id="ca-base" type="date" class="tool-input">
                            </div>
                            <div>
                                <label for="ca-amount" class="tool-label">数量（可为负）</label>
                                <input id="ca-amount" type="number" value="100" class="tool-input">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="ca-unit" class="tool-label">单位</label>
                                <select id="ca-unit" class="tool-select w-full">
                                    <option value="day">天</option>
                                    <option value="week">周</option>
                                    <option value="month">月</option>
                                    <option value="year">年</option>
                                </select>
                            </div>
                        </div>

                        <button type="button" class="tool-btn" data-calc-add>计算</button>

                        <div data-calc-add-result class="hidden space-y-1 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600"></div>
                    </section>

                    <section class="tool-card space-y-4">
                        <h2 class="text-sm font-semibold text-slate-800">农历转公历</h2>

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label for="cl-year" class="tool-label">农历年</label>
                                <input id="cl-year" type="number" min="1901" max="2099" class="tool-input">
                            </div>
                            <div>
                                <label for="cl-month" class="tool-label">月</label>
                                <select id="cl-month" class="tool-select w-full"></select>
                            </div>
                            <div>
                                <label for="cl-day" class="tool-label">日</label>
                                <input id="cl-day" type="number" min="1" max="30" value="1" class="tool-input">
                            </div>
                        </div>

                        <label class="flex items-center gap-2.5 text-sm text-slate-600">
                            <input id="cl-leap" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                            <span>按闰月计算（<span data-leap-hint class="text-slate-400">该年无闰月</span>）</span>
                        </label>

                        <button type="button" class="tool-btn" data-calc-lunar>转换为公历</button>

                        <div data-calc-lunar-result class="hidden space-y-1 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600"></div>
                    </section>

                    <section class="tool-card space-y-4">
                        <h2 class="text-sm font-semibold text-slate-800">公历转农历</h2>

                        <div>
                            <label for="cs-date" class="tool-label">公历日期</label>
                            <input id="cs-date" type="date" class="tool-input">
                        </div>

                        <button type="button" class="tool-btn" data-calc-solar>转换为农历</button>

                        <div data-calc-solar-result class="hidden space-y-1 rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-600"></div>
                    </section>
                </div>
            </div>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 全部数据由 <code class="rounded bg-white px-1.5 py-0.5 text-xs">lunar-javascript</code> 在浏览器本地计算，支持 1901—2099 年，无需联网。</p>
                <p>· 农历日期、节气、干支、宜忌按东八区（北京时间）计算；节气交接以当天为准。</p>
                <p>· 法定节假日与调休数据来自库内置表，仅覆盖已公布的年份，未公布时会显示为普通日期。</p>
            </section>
        </div>
    </div>
@endsection
