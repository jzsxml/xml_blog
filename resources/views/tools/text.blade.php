@extends('layouts.site')

@section('title', '文本处理工具')
@section('description', '在线批量处理文本：大小写转换、camelCase / snake_case 等命名风格、全角半角互转、去重、排序、去空行、加行号、HTML 转义，并实时统计字符、词数、行数与字节数。')

@push('vite')
    @vite('resources/js/tools/text.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">文本处理</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">文本处理工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            大小写、命名风格、全角半角与逐行整理都在这里：批量转换与清理文本，输入后即时统计字数、行数与字节数。
        </p>
    </header>

    <div class="space-y-5">

        <div data-tool class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="text-input" class="tool-label mb-0">输入文本</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-clear="#text-input">清空</button>
                    </div>
                </div>

                <textarea id="text-input" class="tool-area mt-2" style="min-height: 12rem"
                          placeholder="在此粘贴或输入需要处理的文本…"></textarea>

                <p id="text-status" class="mt-3 hidden"></p>
            </section>

            <section class="tool-card">
                <h2 class="tool-label">统计信息</h2>
                <div id="text-stats" class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7"></div>
            </section>

            <section class="tool-card">
                <h2 class="tool-label">处理方式（点击立即处理）</h2>
                <div id="text-operations" class="mt-3 space-y-4"></div>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">处理结果</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-copy="#text-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#text-output" data-filename="text.txt">下载</button>
                        <button type="button" class="tool-chip" data-swap="#text-output,#text-input">用作输入</button>
                        <button type="button" class="tool-chip" data-clear="#text-output">清空结果</button>
                    </div>
                </div>

                <pre id="text-output" data-output class="tool-output mt-2" style="min-height: 12rem"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 行去重会忽略行首尾空白，排序按中文拼音顺序，适合整理名单、关键词等逐行数据。</p>
                <p>· 命名风格转换会把 camelCase、snake_case、空格与短横线统一拆成单词再重排，适合整理变量名。</p>
                <p>· 全角转半角会一并处理字母、数字、标点与全角空格（U+3000）；半角转全角则把空格也转为全角。</p>
                <p>· "词数"按英文单词与中文单字分别计数，中文以单字计，仅供参考。</p>
                <p>· 所有处理都是纯文本操作，不会执行或渲染其中的 HTML 代码。</p>
            </section>
        </div>
    </div>
@endsection
