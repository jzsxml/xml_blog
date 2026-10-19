@extends('layouts.site')

@section('title', '数独生成器')
@section('description', '在线数独生成器：一键生成简单、中等、困难、专家四档 9×9 数独，题目保证唯一解；支持候选数笔记、提示、撤销、检查、计时与打印，全部在浏览器本地完成。')

@push('vite')
    @vite('resources/js/tools/sudoku.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">数独生成器</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">数独生成器</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            选好难度即可生成一道标准 9×9 数独，每道题都经过唯一解校验。支持候选数笔记、提示、撤销、计时与打印，
            生成与解题全部在浏览器本地完成，不会产生任何请求。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-[20rem_minmax(0,1fr)]">

            <section class="tool-card space-y-4">
                <div>
                    <label for="sd-level" class="tool-label">难度</label>
                    <select id="sd-level" class="tool-input"></select>
                    <p id="sd-level-hint" class="tool-hint"></p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <button type="button" id="sd-new" class="tool-btn col-span-2">生成新题</button>
                    <button type="button" id="sd-restart" class="tool-btn-ghost">重新开始</button>
                    <button type="button" id="sd-undo" class="tool-btn-ghost">撤销</button>
                    <button type="button" id="sd-hint" class="tool-btn-ghost">提示</button>
                    <button type="button" id="sd-check" class="tool-btn-ghost">检查</button>
                    <button type="button" id="sd-notes" class="tool-btn-ghost sd-notes-toggle" aria-pressed="false">笔记：关</button>
                    <button type="button" id="sd-solve" class="tool-btn-ghost">显示答案</button>
                    <button type="button" id="sd-print" class="tool-btn-ghost col-span-2">打印题目</button>
                </div>

                <p id="sd-status" class="hidden" role="status"></p>

                <p class="tool-hint">
                    键盘：数字键填数，方向键移动，Backspace 擦除，N 切换笔记。开启笔记后，数字会记录为候选数。
                </p>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="tool-chip">难度 <strong id="sd-level-badge" class="text-slate-700">--</strong></span>
                        <span class="tool-chip">用时 <strong id="sd-timer" class="tabular-nums text-slate-700">00:00</strong></span>
                        <span class="tool-chip">空格 <strong id="sd-empty" class="tabular-nums text-slate-700">--</strong></span>
                    </div>
                    <span id="sd-progress" class="text-xs tabular-nums text-slate-400">0 / 81</span>
                </div>

                <div class="mt-4 flex justify-center">
                    <div id="sd-board" class="sd-board" role="grid" aria-label="数独棋盘" tabindex="0"></div>
                </div>

                <div id="sd-pad" class="sd-pad"></div>

                <p class="tool-hint text-center">点格子选中后填入数字；灰色为同行、同列、同宫，重复数字会标红。</p>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">如何使用</h2>
            <p>· 每道题都由随机终盘逐格挖空生成，并实时校验解的唯一性，所以答案一定只有一个。</p>
            <p>· 「提示」会补一个正确的数字；「检查」会把填错的格子标红；「显示答案」直接填满整盘，之后可以点「重新开始」再练。</p>
            <p>· 开启「笔记」后，点击格子和数字可以添加或删除候选数；填入正式数字时会自动清掉同行、同列、同宫的对应候选数。</p>
            <p>· 「打印题目」会在新窗口按 A4 排版，只打印题目与规则，方便做纸质练习；实际提示数以页面显示为准。</p>
        </section>
    </div>
@endsection
