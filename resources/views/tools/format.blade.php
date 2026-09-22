@extends('layouts.site')

@section('title', '代码格式化与 HTML 工具')
@section('description', '在线格式化工具：HTML、XML、JavaScript、CSS、JSON、SQL、YAML 美化与压缩对比；HTML Meta 信息提取、标签与属性过滤、文本转表格、实体转义，以及 Markdown 实时预览与导出。')

@push('vite')
    @vite('resources/js/tools/format.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">格式化与 HTML</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">代码格式化与 HTML 工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">多语言美化压缩、HTML 结构分析与过滤、Markdown 预览导出。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="format">代码格式化</button>
                <button type="button" class="tool-tab" data-tab="html">HTML 工具</button>
                <button type="button" class="tool-tab" data-tab="markdown">Markdown 预览</button>
            </div>

            {{-- 代码格式化 --}}
            <div data-panel="format" class="space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3 text-sm text-slate-600">
                        <div>
                            <label for="format-language" class="tool-label">语言</label>
                            <select id="format-language" class="tool-select"></select>
                        </div>
                        <div>
                            <label for="format-indent" class="tool-label">缩进</label>
                            <select id="format-indent" class="tool-select">
                                <option value="2">2 空格</option>
                                <option value="4">4 空格</option>
                                <option value="1">1 空格</option>
                            </select>
                        </div>
                        <div>
                            <label for="format-keyword" class="tool-label">SQL 关键字</label>
                            <select id="format-keyword" class="tool-select">
                                <option value="upper">大写</option>
                                <option value="lower">小写</option>
                                <option value="preserve">保持原样</option>
                            </select>
                        </div>
                        <button type="button" id="format-run" class="tool-btn tool-btn-sm">格式化</button>
                        <button type="button" id="format-minify" class="tool-btn-ghost tool-btn-sm">压缩</button>
                        <button type="button" class="tool-chip" data-sample="code" data-sample-target="#format-input">示例代码</button>
                        <button type="button" class="tool-chip" data-clear="#format-input,#format-output">清空</button>
                    </div>

                    <div id="format-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div>
                            <label for="format-input" class="tool-label">原始代码</label>
                            <textarea id="format-input" class="tool-area" style="min-height: 16rem" placeholder="粘贴需要格式化或压缩的代码…"></textarea>
                        </div>
                        <div>
                            <label for="format-output" class="tool-label">处理结果</label>
                            <textarea id="format-output" class="tool-area" style="min-height: 16rem" readonly placeholder="处理结果会显示在这里…"></textarea>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-copy="#format-output">复制结果</button>
                        <button type="button" class="tool-chip" data-download="#format-output" data-filename="formatted.txt">下载</button>
                        <button type="button" class="tool-chip" data-swap="#format-output,#format-input">结果用作输入</button>
                    </div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">体积对比</h2>
                    <div id="format-size" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4"></div>
                    <p class="tool-hint">JavaScript / CSS 的压缩使用 terser 与 csso，首次点击时按需加载。</p>
                </section>
            </div>

            {{-- HTML 工具 --}}
            <div data-panel="html" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="html-input" class="tool-label mb-0">HTML 源码</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="html" data-sample-target="#html-input">示例页面</button>
                            <button type="button" class="tool-chip" data-clear="#html-input">清空</button>
                        </div>
                    </div>
                    <textarea id="html-input" class="tool-area mt-2" style="min-height: 10rem" placeholder="粘贴 HTML 源码…"></textarea>
                    <div id="html-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">Meta 信息与结构统计</h2>
                        <button type="button" id="meta-run" class="tool-btn tool-btn-sm">分析</button>
                    </div>
                    <div id="meta-summary" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6"></div>
                    <div id="meta-table" class="mt-3 overflow-x-auto"></div>
                    <div id="meta-headings" class="mt-3"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">标签与属性过滤</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="filter-remove-tags" class="tool-label">删除标签（逗号分隔）</label>
                            <input id="filter-remove-tags" class="tool-input" value="script,style,noscript">
                        </div>
                        <div>
                            <label for="filter-unwrap-tags" class="tool-label">保留内容但去掉标签（解包）</label>
                            <input id="filter-unwrap-tags" class="tool-input" placeholder="例如 span,font,div">
                        </div>
                        <div>
                            <label for="filter-remove-attrs" class="tool-label">删除属性（逗号分隔）</label>
                            <input id="filter-remove-attrs" class="tool-input" value="class,style,data-*,on*">
                        </div>
                        <div class="flex items-end gap-4 text-sm text-slate-600">
                            <label class="flex items-center gap-2"><input id="filter-comments" type="checkbox" checked class="rounded border-slate-300"> 移除注释</label>
                            <button type="button" id="filter-run" class="tool-btn tool-btn-sm">过滤</button>
                        </div>
                    </div>

                    <div class="mt-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="tool-label mb-0">过滤结果</label>
                            <button type="button" class="tool-chip" data-copy="#filter-output">复制</button>
                        </div>
                        <pre id="filter-output" data-output class="tool-output mt-2" style="min-height: 9rem"></pre>
                    </div>
                    <div id="filter-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">文本转表格</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-3 text-sm text-slate-600">
                        <label class="flex items-center gap-2">分隔符
                            <input id="table-delimiter" class="tool-input w-20" value=",">
                        </label>
                        <label class="flex items-center gap-2"><input id="table-header" type="checkbox" checked class="rounded border-slate-300"> 首行作为表头</label>
                        <label class="flex items-center gap-2"><input id="table-index" type="checkbox" class="rounded border-slate-300"> 添加序号列</label>
                        <div class="flex items-center gap-2">
                            <span>输出</span>
                            <select id="table-format" class="tool-select">
                                <option value="html">HTML 表格</option>
                                <option value="markdown">Markdown 表格</option>
                            </select>
                        </div>
                        <button type="button" id="table-run" class="tool-btn tool-btn-sm">转换</button>
                    </div>
                    <textarea id="table-input" class="tool-area mt-3" style="min-height: 7rem">姓名,城市,年龄
张三,北京,28
李四,上海,32
王五,广州,25</textarea>
                    <div class="mt-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="tool-label mb-0">表格结果</label>
                            <button type="button" class="tool-chip" data-copy="#table-output">复制</button>
                        </div>
                        <pre id="table-output" data-output class="tool-output mt-2" style="min-height: 6rem"></pre>
                    </div>
                    <div id="table-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">HTML 实体转义</h2>
                    <textarea id="entity-input" class="tool-area mt-3" style="min-height: 5rem" placeholder="输入包含 &lt; &gt; 或 &amp;lt; 的内容…"></textarea>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" id="entity-escape" class="tool-btn tool-btn-sm">转义</button>
                        <button type="button" id="entity-unescape" class="tool-btn-ghost tool-btn-sm">反转义</button>
                        <button type="button" class="tool-chip" data-copy="#entity-output">复制</button>
                    </div>
                    <pre id="entity-output" data-output class="tool-output mt-3" style="min-height: 5rem"></pre>
                    <div id="entity-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- Markdown 预览 --}}
            <div data-panel="markdown" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="md-input" class="tool-label mb-0">Markdown 源码</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="markdown" data-sample-target="#md-input">示例文档</button>
                            <button type="button" class="tool-chip" data-clear="#md-input">清空</button>
                        </div>
                    </div>
                    <textarea id="md-input" class="tool-area mt-2" style="min-height: 14rem" placeholder="# 标题&#10;&#10;支持 GFM：表格、任务列表、代码块、删除线等。"></textarea>
                    <div id="md-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">统计与大纲</h2>
                    <div id="md-stats" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-8"></div>
                    <pre id="md-outline" class="tool-output mt-3" style="min-height: 4rem"></pre>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">预览</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#md-html">复制 HTML</button>
                            <button type="button" id="md-export" class="tool-chip">下载 HTML 文件</button>
                        </div>
                    </div>
                    <div id="md-preview" class="md-preview mt-3 min-h-[12rem] rounded-xl border border-slate-200 bg-white p-5 text-[15px] leading-8 text-slate-700"></div>
                    <pre id="md-html" data-output class="tool-output mt-3 hidden"></pre>
                    <p class="tool-hint">预览会过滤 script、iframe 等危险标签与 on* 事件属性后再渲染。</p>
                </section>
            </div>
        </div>
    </div>
@endsection
