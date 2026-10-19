@extends('layouts.site')

@section('title', '小学口算题生成器')
@section('description', '在线小学口算题生成器：加减乘除随机出题，可选题量、数值范围与运算类型，支持在线作答、自动批改、显示答案与打印，全部在浏览器本地完成。')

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
                    <label for="md-max" class="tool-label">数值范围</label>
                    <select id="md-max" class="tool-input">
                        <option value="20">20 以内</option>
                        <option value="50">50 以内</option>
                        <option value="100" selected>100 以内</option>
                    </select>
                    <p class="tool-hint">加减法结果不超过所选范围；乘除法使用表内口诀。</p>
                </div>

                <div>
                    <label for="md-count" class="tool-label">题目数量</label>
                    <select id="md-count" class="tool-input">
                        <option value="10">10 题</option>
                        <option value="20" selected>20 题</option>
                        <option value="30">30 题</option>
                        <option value="50">50 题</option>
                    </select>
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
            <p>· 乘法与除法使用 2–9 的表内口诀，不受「数值范围」影响；加减法则按所选范围控制。</p>
            <p>· 打印会打开新窗口，按 A4 两列排版，只打印题目和答题横线，不包含答案。</p>
        </section>
    </div>
@endsection
