@extends('layouts.site')

@section('title', '人民币金额大写转换')
@section('description', '在线人民币金额大小写转换：阿拉伯数字转中文大写（壹贰叁…元角分整），也支持大写金额还原为数字，由服务端接口计算。')

@push('vite')
    @vite('resources/js/tools/rmb.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">金额大写</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">人民币金额大写转换</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            自动处理零、万、亿等复杂进位，支持千分位输入与四舍五入，也可把大写金额还原为数字。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool data-endpoint="{{ route('api.tools.rmb') }}" class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label for="rmb-input" class="tool-label mb-0">金额</label>
                    <div class="flex flex-wrap items-center gap-3">
                        <label for="rmb-direction" class="sr-only">转换方向</label>
                        <select id="rmb-direction" class="tool-select">
                            <option value="to-upper">数字 → 大写</option>
                            <option value="to-number">大写 → 数字</option>
                        </select>
                        <button type="button" class="tool-chip" data-clear="#rmb-input">清空</button>
                    </div>
                </div>

                <textarea id="rmb-input" class="tool-area mt-2" style="min-height: 5rem"
                          placeholder="例如 1234567.89，或 壹佰贰拾叁万肆仟伍佰陆拾柒元捌角玖分"></textarea>

                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="self-center text-xs text-slate-400">示例：</span>
                    <button type="button" class="tool-chip" data-sample="金额1" data-sample-target="#rmb-input" data-set-direction="to-upper">1,234.56</button>
                    <button type="button" class="tool-chip" data-sample="金额2" data-sample-target="#rmb-input" data-set-direction="to-upper">10,000</button>
                    <button type="button" class="tool-chip" data-sample="金额3" data-sample-target="#rmb-input" data-set-direction="to-upper">1,234,567.89</button>
                    <button type="button" class="tool-chip" data-sample="金额4" data-sample-target="#rmb-input" data-set-direction="to-upper">0.5</button>
                    <button type="button" class="tool-chip" data-sample="金额5" data-sample-target="#rmb-input" data-set-direction="to-upper">100,000,000</button>
                    <button type="button" class="tool-chip" data-sample="大写1" data-sample-target="#rmb-input" data-set-direction="to-number">壹万贰仟叁佰肆拾伍元陆角柒分</button>
                </div>

                <p id="rmb-status" class="mt-3 hidden"></p>
            </section>

            <section class="flex flex-wrap gap-2">
                <button type="button" id="rmb-run" class="tool-btn">转换</button>
                <button type="button" id="rmb-swap" class="tool-btn-ghost">结果作为输入并反向转换</button>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">转换结果</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="rmb-stats" class="text-xs text-slate-400"></span>
                        <button type="button" class="tool-chip" data-copy="#rmb-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#rmb-output" data-filename="rmb.txt">下载</button>
                    </div>
                </div>

                <pre id="rmb-output" data-output class="tool-output mt-2" style="min-height: 5rem"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">转换规则与接口</h2>
                <ul class="list-disc space-y-1.5 pl-5">
                    <li>整数部分按四位一节处理，正确处理“壹万零壹元整”“壹亿零壹万零壹元整”等补零场景。</li>
                    <li>小数部分四舍五入到分：角为 0 分不为 0 时补“零”（壹元零伍分），分为 0 时角后加“整”。</li>
                    <li>支持最多 16 位整数（9999 万亿元），并支持负数（前置“负”）。</li>
                    <li>
                        服务端接口 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">POST {{ route('api.tools.rmb') }}</code>
                        ，请求体 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{ text, direction: "to-upper" | "to-number" }</code>。
                    </li>
                </ul>
                <p>实现位于 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">RmbService</code>，全程使用字符串运算以避免浮点误差。</p>
            </section>
        </div>
    </div>
@endsection
