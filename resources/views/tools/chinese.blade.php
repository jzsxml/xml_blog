@extends('layouts.site')

@section('title', '简体繁体转换')
@section('description', '在线简繁转换工具，基于 OpenCC 词典支持台湾、香港、日本等地区用词与词汇级转换，由服务端接口实现。')

@push('vite')
    @vite('resources/js/tools/chinese.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">简繁转换</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">简体 / 繁体转换</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            基于 OpenCC 词典，支持台湾正体、香港繁体、日本新字体等地区习惯用词与词汇级转换。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool data-endpoint="{{ route('api.tools.chinese') }}" class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="chinese-input" class="tool-label mb-0">原始内容</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="默认" data-sample-target="#chinese-input">简体示例</button>
                        <button type="button" class="tool-chip" data-sample="繁体" data-sample-target="#chinese-input">繁体示例</button>
                        <button type="button" class="tool-chip" data-sample="词汇" data-sample-target="#chinese-input">词汇示例</button>
                        <button type="button" class="tool-chip" data-clear="#chinese-input">清空</button>
                    </div>
                </div>

                <textarea id="chinese-input" class="tool-area mt-2" style="min-height: 9rem"
                          placeholder="请输入需要转换的中文内容…"></textarea>

                <p id="chinese-status" class="mt-3 hidden"></p>
            </section>

            <section class="tool-card grid gap-4 sm:grid-cols-[minmax(0,1fr)_auto]">
                <div>
                    <label for="chinese-strategy" class="tool-label">转换策略</label>
                    <select id="chinese-strategy" class="tool-select w-full">
                        <optgroup label="简体 → 其他">
                            @foreach (\App\Services\ChineseConverterService::SIMPLIFIED_STRATEGIES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="繁体 / 其他 → 简体">
                            @foreach (\App\Services\ChineseConverterService::TRADITIONAL_STRATEGIES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="地区互转">
                            @foreach (\App\Services\ChineseConverterService::OTHER_STRATEGIES as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                <div class="flex flex-wrap gap-2 self-end">
                    <button type="button" id="chinese-run" class="tool-btn">转换</button>
                    <button type="button" id="chinese-reverse" class="tool-btn-ghost">反向转换</button>
                    <button type="button" id="chinese-compare" class="tool-btn-ghost">简繁对比</button>
                </div>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">转换结果</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="chinese-stats" class="text-xs text-slate-400"></span>
                        <button type="button" class="tool-chip" data-copy="#chinese-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#chinese-output" data-filename="chinese.txt">下载</button>
                        <button type="button" class="tool-chip" data-swap="#chinese-output,#chinese-input">用作输入</button>
                    </div>
                </div>

                <pre id="chinese-output" data-output class="tool-output mt-2" style="min-height: 9rem"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">前后端说明</h2>
                <p>
                    · 前端 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">resources/js/tools/chinese.js</code>
                    调用 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">POST {{ route('api.tools.chinese') }}</code>，
                    请求体为 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{ text, strategy }</code>，返回结果中带有可用于反向转换的策略。
                </p>
                <p>
                    · 服务端 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">ChineseConverterService</code>
                    基于 OpenCC 词典实现，策略列表会随缓存一起下发给页面渲染。
                </p>
                <p>· 含词汇本地化的策略（如“台湾正体·词汇”）会把“软件 / 视频 / 网络”等词替换为当地习惯用词。</p>
            </section>
        </div>
    </div>
@endsection
