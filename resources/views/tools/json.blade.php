@extends('layouts.site')

@section('title', 'JSON 格式化 / 转换')
@section('description', '在线 JSON 解析、校验、格式化、压缩、转义，以及转换为 JS 对象、TypeScript 接口与 PHP 数组。')

@push('vite')
    @vite('resources/js/tools/json.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">JSON 工具</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">JSON 解析 / 格式化 / 转换</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            本地校验 JSON 语法并定位错误位置，支持格式化、压缩、转义，以及 JS 对象、TypeScript 接口、PHP 数组转换。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="json-input" class="tool-label mb-0">输入 JSON</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="sample" data-sample-target="#json-input">载入示例</button>
                        <button type="button" class="tool-chip" data-clear="#json-input">清空输入</button>
                    </div>
                </div>

                <textarea id="json-input" data-input class="tool-area mt-2"
                          placeholder='{"name": "blog", "tags": ["laravel", "vue"]}'></textarea>

                <p id="json-status" class="mt-3 hidden"></p>
            </section>

            <section class="flex flex-wrap gap-2">
                <button type="button" id="json-format-2" class="tool-btn">格式化（2 空格）</button>
                <button type="button" id="json-format-4" class="tool-btn-ghost">格式化（4 空格）</button>
                <button type="button" id="json-minify" class="tool-btn-ghost">压缩</button>
                <button type="button" id="json-validate" class="tool-btn-ghost">校验</button>
                <button type="button" id="json-sort" class="tool-btn-ghost">键排序</button>
                <span class="mx-1 hidden h-8 w-px self-center bg-slate-200 sm:block"></span>
                <button type="button" id="json-escape" class="tool-btn-ghost">转义</button>
                <button type="button" id="json-escape-unicode" class="tool-btn-ghost">Unicode 转义</button>
                <button type="button" id="json-unescape" class="tool-btn-ghost">去转义</button>
                <span class="mx-1 hidden h-8 w-px self-center bg-slate-200 sm:block"></span>
                <button type="button" id="json-to-js" class="tool-btn-ghost">→ JS 对象</button>
                <button type="button" id="json-to-ts" class="tool-btn-ghost">→ TS 接口</button>
                <button type="button" id="json-to-php" class="tool-btn-ghost">→ PHP 数组</button>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">输出结果</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="json-size" class="text-xs text-slate-400"></span>
                        <button type="button" class="tool-chip" data-copy="#json-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#json-output" data-filename="result.json">下载</button>
                        <button type="button" class="tool-chip" data-swap="#json-output,#json-input">用作输入</button>
                    </div>
                </div>

                <pre id="json-output" data-output class="tool-output mt-2"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 校验失败时会给出错误所在的行与列，并用 ^ 标记出错位置。</p>
                <p>· “转义”会把输入内容转义成可嵌入字符串字面量的形式；“去转义”则还原为原始文本并放回输入框。</p>
                <p>· 转换为 TS 接口时，嵌套对象会自动生成独立的 interface，数组会生成对应的类型标注。</p>
            </section>
        </div>
    </div>
@endsection
