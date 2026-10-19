@extends('layouts.site')

@section('title', '在线记分板')
@section('description', '在线记分板：两队比分加减、局数统计、倒计时与全屏投屏展示，队名可自定义，支持红蓝、明亮、LED 四种模板；比分与设置自动保存在浏览器本地，适合篮球、足球、羽毛球、棋牌与电竞比赛。')

@push('vite')
    @vite('resources/js/tools/scoreboard.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">在线记分板</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">在线记分板</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            两队比分、局数与倒计时一屏搞定。点击比分即可 +1，队名可以直接修改，全屏后适合电视、投影或现场大屏；
            所有设置自动保存在本机，刷新页面不会丢。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <section class="tool-card">
            <div class="flex flex-wrap items-end gap-3">
                <div class="w-32">
                    <label for="sb-theme" class="tool-label">模板</label>
                    <select id="sb-theme" class="tool-input">
                        <option value="classic">默认</option>
                        <option value="redblue">红蓝对抗</option>
                        <option value="bright">明亮活力</option>
                        <option value="led">LED 大屏</option>
                    </select>
                </div>

                <div class="w-36">
                    <label for="sb-sets" class="tool-label">局数计数器</label>
                    <select id="sb-sets" class="tool-input">
                        <option value="0">不显示</option>
                        <option value="1">1 个</option>
                        <option value="2">2 个</option>
                    </select>
                </div>

                <label class="flex h-10 items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" id="sb-minus" class="size-4 rounded border-slate-300 text-indigo-600">
                    显示 -1 按钮
                </label>

                <label class="flex h-10 items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" id="sb-sound" class="size-4 rounded border-slate-300 text-indigo-600" checked>
                    倒计时提示音
                </label>

                <div class="ml-auto flex flex-wrap gap-2">
                    <button type="button" id="sb-reset" class="tool-btn-ghost">重置比分</button>
                    <button type="button" id="sb-fullscreen" class="tool-btn">全屏展示</button>
                </div>
            </div>

            <p id="sb-status" class="hidden" role="status"></p>

            <p class="tool-hint">比分右键可以 -1（需先打开 -1 按钮）；局数计数器最多两栏，适合三局两胜或五局三胜。</p>
        </section>

        <section id="sb-stage" class="sb-stage" data-theme="classic" aria-label="记分板">
            <div class="sb-toolbar">
                <div class="sb-clock" aria-label="倒计时">
                    <input id="sb-min" type="text" inputmode="numeric" maxlength="2" value="05" aria-label="倒计时分钟">
                    <span class="sb-colon" aria-hidden="true">:</span>
                    <input id="sb-sec" type="text" inputmode="numeric" maxlength="2" value="00" aria-label="倒计时秒">
                </div>

                <div class="sb-timer-actions">
                    <button type="button" id="sb-start" class="sb-action" aria-pressed="false">开始</button>
                    <button type="button" id="sb-timer-reset" class="sb-action sb-action-ghost">重置</button>
                </div>
            </div>

            <div class="sb-teams">
                <div class="sb-team" data-side="home">
                    <input id="sb-home-name" class="sb-name" type="text" value="主队" maxlength="12" aria-label="主队名称">
                    <button type="button" id="sb-home-score" class="sb-score" aria-label="主队加 1 分">0</button>
                    <button type="button" id="sb-home-minus" class="sb-minus hidden" aria-label="主队减 1 分">-1</button>

                    <div id="sb-home-set-row-1" class="sb-set hidden">
                        <span>局数 1</span>
                        <button type="button" id="sb-home-set-1" aria-label="主队第 1 局加 1">0</button>
                    </div>
                    <div id="sb-home-set-row-2" class="sb-set hidden">
                        <span>局数 2</span>
                        <button type="button" id="sb-home-set-2" aria-label="主队第 2 局加 1">0</button>
                    </div>
                </div>

                <div class="sb-vs" aria-hidden="true">VS</div>

                <div class="sb-team" data-side="away">
                    <input id="sb-away-name" class="sb-name" type="text" value="客队" maxlength="12" aria-label="客队名称">
                    <button type="button" id="sb-away-score" class="sb-score" aria-label="客队加 1 分">0</button>
                    <button type="button" id="sb-away-minus" class="sb-minus hidden" aria-label="客队减 1 分">-1</button>

                    <div id="sb-away-set-row-1" class="sb-set hidden">
                        <span>局数 1</span>
                        <button type="button" id="sb-away-set-1" aria-label="客队第 1 局加 1">0</button>
                    </div>
                    <div id="sb-away-set-row-2" class="sb-set hidden">
                        <span>局数 2</span>
                        <button type="button" id="sb-away-set-2" aria-label="客队第 2 局加 1">0</button>
                    </div>
                </div>
            </div>

            <p class="sb-tip">点击比分 +1 · 点击队名可修改 · 全屏后按 Esc 退出</p>

            <button type="button" id="sb-exit" class="sb-exit hidden">退出全屏</button>
        </section>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">怎么用</h2>
            <p>· 点击主队或客队的大数字加 1 分；需要纠错时打开「-1 按钮」，再点减分按钮（也可以右键比分）。</p>
            <p>· 局数计数器用于记录盘分或小局比分，选 1 个或 2 个即可；点小数字加 1，重置比分会一起归零。</p>
            <p>· 点「开始」启动倒计时，倒计时结束会响三声；再次点击可暂停，点「重置」恢复到设定时长。</p>
            <p>· 「全屏展示」只放大记分板本身，比分和计时器会跟着屏幕缩放，适合电视、投影和现场大屏。</p>
            <p>· 队名、比分、主题、局数与倒计时设置会自动保存在本机浏览器，换设备不会同步。</p>
        </section>
    </div>
@endsection
