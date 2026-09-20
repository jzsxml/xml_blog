@extends('layouts.site')

@section('title', '大小写 / 全角半角转换')
@section('description', '在线转换文本大小写与命名风格：大写、小写、标题式、camelCase、snake_case、kebab-case，以及全角半角互转。')

@push('vite')
    @vite('resources/js/tools/case.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">大小写 / 全角半角</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">大小写 / 全角半角转换</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            覆盖大小写切换、编程命名风格转换与全角半角互转，点击按钮即可处理，全部在浏览器本地完成。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="case-input" class="tool-label mb-0">输入内容</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-clear="#case-input">清空</button>
                    </div>
                </div>

                <textarea id="case-input" class="tool-area mt-2" style="min-height: 8rem"
                          placeholder="例如：hello world user-name，或全角文本 ａｂｃ１２３！"></textarea>

                <p id="case-status" class="mt-3 hidden"></p>
            </section>

            <section class="tool-card">
                <h2 class="tool-label">转换方式（点击立即处理）</h2>
                <div id="case-operations" class="mt-3 space-y-4"></div>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">处理结果</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="case-stats" class="text-xs text-slate-400"></span>
                        <button type="button" class="tool-chip" data-copy="#case-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#case-output" data-filename="result.txt">下载</button>
                        <button type="button" class="tool-chip" data-swap="#case-output,#case-input">用作输入</button>
                    </div>
                </div>

                <pre id="case-output" data-output class="tool-output mt-2" style="min-height: 8rem"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 命名风格转换会把 camelCase、snake_case、空格与短横线统一拆分为单词后重新组合，适合整理变量名。</p>
                <p>· 全角转半角会同时处理字母、数字、标点与全角空格（U+3000）；半角转全角则把空格一并转为全角。</p>
                <p>· 中文内容不受大小写影响，可放心混排处理；本工具在浏览器本地完成，不发送请求。</p>
            </section>
        </div>
    </div>
@endsection
