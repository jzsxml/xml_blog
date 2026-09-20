@extends('layouts.site')

@section('title', '汉字转拼音')
@section('description', '在线汉字转拼音工具，支持多音字词库、声调符号/数字、首字母缩写与 URL slug，由服务端接口转换。')

@push('vite')
    @vite('resources/js/tools/pinyin.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">汉字拼音</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">汉字转拼音</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            基于服务端词库识别多音字，支持整句、词组、姓名、首字母缩写与 URL slug 五种常用场景。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool data-endpoint="{{ route('api.tools.pinyin') }}" class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="pinyin-input" class="tool-label mb-0">中文内容</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="重庆银行" data-sample-target="#pinyin-input">多音字示例</button>
                        <button type="button" class="tool-chip" data-sample="姓名" data-sample-target="#pinyin-input">姓名示例</button>
                        <button type="button" class="tool-chip" data-sample="成语" data-sample-target="#pinyin-input">常用词示例</button>
                        <button type="button" class="tool-chip" data-clear="#pinyin-input">清空</button>
                    </div>
                </div>

                <textarea id="pinyin-input" class="tool-area mt-2" style="min-height: 8rem"
                          placeholder="请输入需要转换的汉字内容…"></textarea>

                <p id="pinyin-status" class="mt-3 hidden"></p>
            </section>

            <section class="tool-card grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="pinyin-mode" class="tool-label">转换模式</label>
                    <select id="pinyin-mode" class="tool-select w-full">
                        <option value="sentence">整句（词库识别多音字）</option>
                        <option value="phrase">词组（忽略标点）</option>
                        <option value="full">完整保留标点</option>
                        <option value="name">姓名（姓氏读音）</option>
                        <option value="abbr">首字母缩写</option>
                        <option value="permalink">URL slug</option>
                        <option value="chars">逐字（不用词库）</option>
                    </select>
                </div>

                <div>
                    <label for="pinyin-tone" class="tool-label">声调风格</label>
                    <select id="pinyin-tone" class="tool-select w-full">
                        <option value="symbol">符号（zhōng）</option>
                        <option value="number">数字（zhong1）</option>
                        <option value="none">无声调</option>
                    </select>
                </div>

                <div>
                    <label for="pinyin-separator" class="tool-label">分隔符</label>
                    <select id="pinyin-separator" class="tool-select w-full">
                        <option value=" ">空格</option>
                        <option value="none">无</option>
                        <option value="-">连字符 -</option>
                        <option value="_">下划线 _</option>
                        <option value=".">点 .</option>
                        <option value="/">斜杠 /</option>
                    </select>
                </div>

                <div class="space-y-2.5 self-end">
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input id="pinyin-uppercase" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                        全部大写
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input id="pinyin-capitalize" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                        每词首字母大写
                    </label>
                </div>
            </section>

            <section class="flex flex-wrap gap-2">
                <button type="button" id="pinyin-run" class="tool-btn">开始转换</button>
                <button type="button" id="pinyin-short" class="tool-btn-ghost">结果转为无声调拼音</button>
            </section>

            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">拼音结果</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="pinyin-stats" class="text-xs text-slate-400"></span>
                        <button type="button" class="tool-chip" data-copy="#pinyin-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#pinyin-output" data-filename="pinyin.txt">下载</button>
                        <button type="button" class="tool-chip" data-swap="#pinyin-output,#pinyin-input">用作输入</button>
                    </div>
                </div>

                <pre id="pinyin-output" data-output class="tool-output mt-2" style="min-height: 8rem"></pre>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">前后端说明</h2>
                <p>
                    · 前端页面 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">resources/js/tools/pinyin.js</code>
                    负责收集参数并调用服务端接口 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">POST {{ route('api.tools.pinyin') }}</code>。
                </p>
                <p>
                    · 服务端由
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">PinyinController</code>
                    与
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">PinyinService</code>
                    实现，请求体为 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{ text, mode, tone, separator, uppercase, capitalize }</code>。
                </p>
                <p>· 词库会正确处理“重庆 chóng qìng”“银行 yín háng”“单 shàn 田芳”等多音字；单次最多 3000 字，接口限流 60 次/分钟。</p>
            </section>
        </div>
    </div>
@endsection
