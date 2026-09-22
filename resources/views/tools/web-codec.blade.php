@extends('layouts.site')

@section('title', 'URL 与编码查询工具')
@section('description', '在线 URL 参数工具：链接结构拆解、查询参数与 JSON 互转、按模板批量生成链接；编码查询支持 ASCII、Unicode、UTF-8、UTF-16 与 GBK 编码表，以及 Emoji 表情与特殊符号大全。')

@push('vite')
    @vite('resources/js/tools/web-codec.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">URL 与编码查询</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">URL 与编码查询</h1>
        <p class="mt-1.5 text-sm text-slate-500">解析链接参数、与 JSON 互转、批量生成链接，并查询字符的各类编码。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="url">URL 参数工具</button>
                <button type="button" class="tool-tab" data-tab="codes">编码表查询</button>
                <button type="button" class="tool-tab" data-tab="symbols">Emoji 与符号</button>
            </div>

            {{-- URL 参数工具 --}}
            <div data-panel="url" class="space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="url-input" class="tool-label mb-0">URL 或查询参数</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="url" data-sample-target="#url-input">示例链接</button>
                            <button type="button" class="tool-chip" data-clear="#url-input">清空</button>
                        </div>
                    </div>
                    <textarea id="url-input" class="tool-area mt-2" style="min-height: 5rem" placeholder="https://example.com/search?q=在线工具&page=2&tag=php&tag=laravel"></textarea>
                    <div id="url-summary" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3"></div>
                    <div id="url-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">参数明细</h2>
                        <button type="button" class="tool-chip" data-copy="#url-json">复制 JSON</button>
                    </div>
                    <div id="url-params" class="mt-3 overflow-x-auto"></div>
                    <pre id="url-json" data-output class="tool-output mt-3" style="min-height: 6rem"></pre>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">JSON ↔ 查询参数</h2>
                    <div class="mt-3 grid gap-4 lg:grid-cols-2">
                        <div>
                            <label for="param-json" class="tool-label">JSON 对象</label>
                            <textarea id="param-json" class="tool-area" style="min-height: 8rem">{
    "q": "在线工具",
    "page": 2,
    "tags": ["php", "laravel"],
    "debug": false
}</textarea>
                        </div>
                        <div>
                            <label for="param-query" class="tool-label">查询参数</label>
                            <textarea id="param-query" class="tool-area" style="min-height: 8rem"></textarea>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">链接前缀
                            <input id="param-base" class="tool-input w-64" placeholder="可选，例如 https://example.com/search">
                        </label>
                        <label class="flex items-center gap-2"><input id="param-encode" type="checkbox" checked class="rounded border-slate-300"> URL 编码</label>
                        <label class="flex items-center gap-2"><input id="param-sort" type="checkbox" class="rounded border-slate-300"> 按键名排序</label>
                        <button type="button" id="param-to-query" class="tool-btn tool-btn-sm">JSON → 参数</button>
                        <button type="button" id="param-to-json" class="tool-btn-ghost tool-btn-sm">参数 → JSON</button>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-copy="#param-query">复制参数</button>
                        <button type="button" class="tool-chip" data-copy="#param-link">复制完整链接</button>
                    </div>
                    <pre id="param-link" data-output class="tool-output mt-3" style="min-height: 4rem"></pre>
                    <div id="param-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">批量生成链接</h2>
                    <label for="batch-template" class="tool-label mt-3">模板（支持 {i} 序号、{n} 补零序号、{v} 列表值）</label>
                    <input id="batch-template" class="tool-input" value="https://example.com/page/{n}?kw={v}">

                    <div class="mt-3 flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">起始
                            <input id="batch-start" type="number" class="tool-input w-20" value="1">
                        </label>
                        <label class="flex items-center gap-2">结束
                            <input id="batch-end" type="number" class="tool-input w-20" value="5">
                        </label>
                        <label class="flex items-center gap-2">补零位数
                            <input id="batch-pad" type="number" min="1" class="tool-input w-20" value="2">
                        </label>
                        <button type="button" id="batch-run" class="tool-btn tool-btn-sm">生成</button>
                        <button type="button" class="tool-chip" data-copy="#batch-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#batch-output" data-filename="urls.txt">下载</button>
                    </div>

                    <label for="batch-values" class="tool-label mt-3">或按列表值生成（每行 / 逗号分隔，填写后忽略序号范围）</label>
                    <textarea id="batch-values" class="tool-area" style="min-height: 5rem" placeholder="laravel&#10;php&#10;vue"></textarea>

                    <pre id="batch-output" data-output class="tool-output mt-3" style="min-height: 6rem"></pre>
                    <div id="batch-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 编码表查询 --}}
            <div data-panel="codes" class="hidden space-y-5">
                <section class="tool-card">
                    <label for="char-input" class="tool-label">字符编码详情</label>
                    <input id="char-input" class="tool-input mt-2" value="工" placeholder="输入一个字符，或多个字符逐个查询">
                    <div id="char-result" class="mt-3 space-y-2"></div>
                    <div id="char-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">ASCII 编码表</h2>
                    <div class="mt-3 flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">起始
                            <input id="ascii-from" type="number" min="0" max="127" value="32" class="tool-input w-24">
                        </label>
                        <label class="flex items-center gap-2">结束
                            <input id="ascii-to" type="number" min="0" max="127" value="79" class="tool-input w-24">
                        </label>
                        <button type="button" id="ascii-run" class="tool-btn tool-btn-sm">查询</button>
                        <button type="button" class="tool-chip" data-copy="#ascii-output">复制</button>
                    </div>
                    <div id="ascii-table" class="mt-3 overflow-x-auto"></div>
                    <pre id="ascii-output" data-output class="tool-output mt-3 hidden"></pre>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">Unicode 码点表</h2>
                    <div class="mt-3 flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">起始码点
                            <input id="unicode-start" class="tool-input w-32" value="4E00">
                        </label>
                        <label class="flex items-center gap-2">数量
                            <input id="unicode-count" type="number" min="1" max="512" value="32" class="tool-input w-24">
                        </label>
                        <button type="button" id="unicode-run" class="tool-btn tool-btn-sm">查询</button>
                        <button type="button" class="tool-chip" data-copy="#unicode-output">复制</button>
                    </div>
                    <div id="unicode-table" class="mt-3 overflow-x-auto"></div>
                    <pre id="unicode-output" data-output class="tool-output mt-3 hidden"></pre>
                    <div id="unicode-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">GBK 编码表（高位字节区间）</h2>
                    <div class="mt-3 flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">起始
                            <input id="gbk-from" class="tool-input w-24" value="B0">
                        </label>
                        <label class="flex items-center gap-2">结束
                            <input id="gbk-to" class="tool-input w-24" value="B0">
                        </label>
                        <button type="button" id="gbk-run" class="tool-btn tool-btn-sm">查询</button>
                    </div>
                    <div id="gbk-table" class="mt-3 overflow-x-auto"></div>
                    <div id="gbk-status" class="mt-3 hidden"></div>
                    <p class="tool-hint">依赖浏览器内置 GBK 解码表（Chrome / Edge / Firefox 均支持），一次最多展示 2000 个汉字。</p>
                </section>
            </div>

            {{-- Emoji 与符号 --}}
            <div data-panel="symbols" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">Emoji 表情</h2>
                        <span class="tool-hint mt-0">点击任意表情即可复制</span>
                    </div>
                    <div id="emoji-groups" class="mt-3 space-y-4"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">特殊符号</h2>
                        <span class="tool-hint mt-0">点击任意符号即可复制</span>
                    </div>
                    <div id="symbol-groups" class="mt-3 space-y-4"></div>
                </section>
            </div>
        </div>
    </div>
@endsection
