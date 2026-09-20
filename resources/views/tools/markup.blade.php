@extends('layouts.site')

@section('title', 'JS / HTML 转换')
@section('description', '在线 HTML 与 JS 字符串互转：转义为单引号、双引号、JSON、模板字符串或 document.write 语句，并支持反向还原与 HTML 实体转换。')

@push('vite')
    @vite('resources/js/tools/markup.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">JS / HTML 转换</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">JS / HTML 转换</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            把 HTML 转义成可以直接粘贴进 JS 的字符串，或把 JS 字符串、document.write、数组拼接还原为 HTML。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-end gap-4">
                    <div class="min-w-[14rem]">
                        <label for="markup-mode" class="tool-label">转换方式</label>
                        <select id="markup-mode" class="tool-select w-full"></select>
                    </div>

                    <div id="markup-style-row" class="min-w-[14rem]">
                        <label for="markup-style" class="tool-label">字符串形式</label>
                        <select id="markup-style" class="tool-select w-full"></select>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="markup-sample-html" class="tool-chip">HTML 示例</button>
                        <button type="button" id="markup-sample-js" class="tool-chip">JS 示例</button>
                        <button type="button" id="markup-run" class="tool-btn">转换</button>
                    </div>
                </div>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="markup-input" class="tool-label mb-0">输入内容</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-clear="#markup-input">清空</button>
                    </div>
                </div>

                <textarea id="markup-input" class="tool-area mt-2" style="min-height: 11rem" spellcheck="false"></textarea>
                <p id="markup-status" class="mt-3 hidden"></p>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">转换结果</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="markup-stats" class="text-xs text-slate-400"></span>
                        <button type="button" class="tool-chip" data-copy="#markup-output">复制</button>
                        <button type="button" id="markup-download" class="tool-chip" data-download="#markup-output" data-filename="output.txt">下载</button>
                        <button type="button" class="tool-chip" data-swap="#markup-output,#markup-input">用作输入</button>
                    </div>
                </div>

                <pre id="markup-output" data-output class="tool-output mt-2" style="min-height: 11rem" spellcheck="false"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">使用说明</h2>
                <ul class="list-disc space-y-1.5 pl-5">
                    <li>「HTML → JS 字符串」会转义引号、反斜杠与换行，可选择单引号、双引号、JSON（推荐）或模板字符串形式。</li>
                    <li>「JS 字符串 → HTML」可自动识别字符串字面量、<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">document.write(...)</code> 与数组拼接写法，并还原 JSON 转义或 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">\u4e2d</code> 之类的转义字符。</li>
                    <li>多行 HTML 推荐使用「数组拼接」，避免生成难以维护的超长单行字符串。</li>
                    <li>HTML 实体转换支持命名实体与数字实体（如 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">&amp;#39;</code>、<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">&amp;nbsp;</code>）。</li>
                </ul>
            </section>
        </div>
    </div>
@endsection
