@extends('layouts.site')

@section('title', '小学口算题生成器')
@section('description', '在线小学口算题生成器：加减乘除随机出题，可选打印页数、数字位数（一至五位数）、运算数与运算类型，支持在线作答、自动批改、显示答案与打印，全部在浏览器本地完成。')

@push('vite')
    @vite('resources/js/tools/math-drill.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">小学口算题</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">小学口算题生成器</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            选择范围、题量与运算类型，一键生成口算练习；可以在线作答并自动批改，也可以打印成纸质练习。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-[20rem_minmax(0,1fr)]">
            <section class="tool-card space-y-4">
                <div>
                    <label for="md-digits" class="tool-label">数字位数</label>
                    <select id="md-digits" class="tool-input">
                        <option value="1">一位数（1–9）</option>
                        <option value="2" selected>两位数（10–99）</option>
                        <option value="3">三位数（100–999）</option>
                        <option value="4">四位数（1000–9999）</option>
                        <option value="5">五位数（10000–99999）</option>
                    </select>
                    <p class="tool-hint">加减法里的每个数都按所选位数生成（三数 / 四数同理）；乘法为「多位数 × 一位数」，除法的商按所选位数，括号 / 分数 / 小数等按各自规则。</p>
                </div>

                <div>
                    <label for="md-pages" class="tool-label">打印页数</label>
                    <select id="md-pages" class="tool-input">
                        <option value="1" selected>1 页（60 题）</option>
                        <option value="2">2 页（120 题）</option>
                        <option value="3">3 页（180 题）</option>
                        <option value="4">4 页（240 题）</option>
                        <option value="5">5 页（300 题）</option>
                    </select>
                    <p class="tool-hint">每页 A4 三列 × 20 行 = 60 题，选几页就打印几张纸。</p>
                </div>

                <div>
                    <label for="md-terms" class="tool-label">每个算式的运算数</label>
                    <select id="md-terms" class="tool-input">
                        <option value="2" selected>两个数（如 3 + 5）</option>
                        <option value="3">三个数（如 1 + 2 + 3）</option>
                        <option value="4">四个数（如 1 + 2 + 3 + 4）</option>
                    </select>
                    <p class="tool-hint">只作用于加 / 减 / 乘 / 除；选三个 / 四个数就出 a op b op c (op d)，括号、分数、平方等题型自带结构，不受影响。</p>
                </div>

                <div>
                    <span class="tool-label">运算类型</span>
                    <div id="md-ops" class="grid grid-cols-2 gap-2 text-sm text-slate-600">
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="add" checked class="h-4 w-4 accent-indigo-600"> 加法
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="sub" checked class="h-4 w-4 accent-indigo-600"> 减法
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="mul" checked class="h-4 w-4 accent-indigo-600"> 乘法
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="div" checked class="h-4 w-4 accent-indigo-600"> 除法
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="bracket" class="h-4 w-4 accent-indigo-600"> 括号运算
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="fraction" class="h-4 w-4 accent-indigo-600"> 分数
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="decimal" class="h-4 w-4 accent-indigo-600"> 小数
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="square" class="h-4 w-4 accent-indigo-600"> 平方
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="cube" class="h-4 w-4 accent-indigo-600"> 立方
                        </label>
                        <label class="flex min-h-10 items-center gap-2 rounded-xl border border-slate-200 px-3">
                            <input type="checkbox" value="percent" class="h-4 w-4 accent-indigo-600"> 百分比
                        </label>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="md-generate" class="tool-btn">换一批题</button>
                    <button type="button" id="md-check" class="tool-btn-ghost">批改</button>
                    <button type="button" id="md-reveal" class="tool-btn-ghost">显示答案</button>
                    <button type="button" id="md-reset" class="tool-btn-ghost">重做</button>
                    <button type="button" id="md-print" class="tool-btn-ghost">打印题目</button>
                </div>

                <p id="md-status" class="hidden" role="status"></p>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="tool-chip">用时 <strong id="md-timer" class="tabular-nums text-slate-700">00:00</strong></span>
                        <span class="tool-chip">成绩 <strong id="md-score" class="text-slate-700">未批改</strong></span>
                    </div>
                    <span class="text-xs text-slate-400">答完点「批改」查看对错</span>
                </div>

                <div id="md-list" class="mt-4 grid gap-2 sm:grid-cols-2 xl:grid-cols-3"></div>

                <p class="tool-hint">输入答案后按 Enter 跳到下一题；填入的数字会保留在页面上，不会上传。</p>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 加法和减法保证结果为非负整数，除法保证整除，适合小学低年级口算练习。</p>
            <p>· 乘法固定为「多位数 × 一位数（2–9）」，除法的商按所选位数；加减法（含三数 / 四数）里每个数都按所选位数生成。</p>
            <p>· 每个算式的运算数：选「两个数」出 <code>a + b</code>，三个数出 <code>a + b + c</code>，四个数出 <code>a + b + c + d</code>（勾加法就是 <code>1 + 2 + 3 + 4</code>，勾除法就是 <code>120 ÷ 3 ÷ 4 ÷ 2</code>）；每一步都不会出现负数，除法保证连续整除，每个数都按所选位数生成。</p>
            <p>· 括号运算：两步混合运算（如 (a + b) × c、a − (b × c)），答案保证是非负整数；括号、分数、小数、平方、立方、百分比自带结构，不受「运算数」设置影响。</p>
            <p>· 分数：同分母加减、异分母加法、分数乘整数，答案写成最简分数（如 <code>3/4</code>），写成未约分的 <code>6/8</code> 或等价小数也算对；小数：一位小数加减；平方：<code>8²</code>（底数 2–20）与 <code>8² ± b</code> 变体，立方：<code>5³</code>（底数 2–12）与变体，均与数值范围无关；百分比：求「一个数的百分之几」，答案为整数。</p>
            <p>· 打印会打开新窗口，<strong>每页 60 题，选几页就打印几张</strong>，每页都带页码与范围信息；默认 A4 三列 × 20 行，遇到四、五位数或三个以上运算数这类长题目时自动改为两列并缩放字号，保证整题不被裁切，且<strong>等号右侧始终留出约 27mm 写答案</strong>；不编号、不画答题横线、不含答案，答案直接写在等号右边。</p>
        </section>
    </div>
@endsection
