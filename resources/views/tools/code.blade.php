@extends('layouts.site')

@section('title', '代码压缩 / 格式化')
@section('description', '在线压缩与美化 JavaScript、CSS、HTML、JSON、SQL 代码，实时对比体积与压缩率。')

@push('vite')
    @vite('resources/js/tools/code.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">代码工具</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">代码压缩 / 格式化</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            支持 JavaScript、CSS、HTML、JSON、SQL，压缩使用 Terser、csso 等成熟工具，处理全部在浏览器本地完成。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <label for="code-language" class="tool-label mb-0">语言</label>
                        <select id="code-language" class="tool-select">
                            <option value="javascript">JavaScript</option>
                            <option value="css">CSS</option>
                            <option value="html">HTML</option>
                            <option value="json">JSON</option>
                            <option value="sql">SQL</option>
                        </select>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="code-sample" class="tool-chip">载入示例</button>
                        <button type="button" class="tool-chip" data-clear="#code-input">清空输入</button>
                    </div>
                </div>

                <textarea id="code-input" data-input class="tool-area mt-3" spellcheck="false"
                          placeholder="在此粘贴代码…"></textarea>

                <p id="code-status" class="mt-3 hidden"></p>
            </section>

            <section class="flex flex-wrap gap-2">
                <button type="button" id="code-format" class="tool-btn">格式化</button>
                <button type="button" id="code-minify" class="tool-btn-ghost">压缩</button>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">处理结果</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="code-stats" class="text-xs text-slate-400"></span>
                        <button type="button" class="tool-chip" data-copy="#code-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#code-output" data-filename="result.js">下载</button>
                        <button type="button" class="tool-chip" data-swap="#code-output,#code-input">用作输入</button>
                    </div>
                </div>

                <pre id="code-output" data-output class="tool-output mt-2" spellcheck="false"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 压缩会移除注释、换行与多余空白，JavaScript 同时开启变量名混淆；请保留一份源码备份。</p>
                <p>· HTML 压缩会保护 pre、textarea、script、style 中的原始内容，但会移除注释。</p>
                <p>· SQL 压缩为简易实现，若脚本包含字符串内的注释符号，建议先用格式化核对结果。</p>
            </section>
        </div>
    </div>
@endsection
