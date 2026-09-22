@extends('layouts.site')

@section('title', '文本进阶工具')
@section('description', '在线文本进阶处理：逐行与逐词对比差异、重复行统计排行、按长度或分隔符分割、拼接为 SQL / JSON / Markdown，转义反转义、字数统计、中英标点转换、目录树生成、键值对转代码与正则表达式测试。')

@push('vite')
    @vite('resources/js/tools/text-extra.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">文本进阶</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">文本进阶工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">对比、统计、分割拼接与正则测试，适合整理日志、名单、配置与代码片段。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="diff">文本对比</button>
                <button type="button" class="tool-tab" data-tab="lines">行处理</button>
                <button type="button" class="tool-tab" data-tab="convert">统计与转换</button>
                <button type="button" class="tool-tab" data-tab="tree">目录树 / 键值对</button>
                <button type="button" class="tool-tab" data-tab="regex">正则测试</button>
            </div>

            {{-- 文本对比 --}}
            <div data-panel="diff" class="space-y-5">
                <section class="tool-card">
                    <div class="grid gap-4 lg:grid-cols-2">
                        <div>
                            <label for="diff-left" class="tool-label">原文</label>
                            <textarea id="diff-left" class="tool-area" style="min-height: 10rem" placeholder="粘贴原始文本…"></textarea>
                        </div>
                        <div>
                            <label for="diff-right" class="tool-label">新文本</label>
                            <textarea id="diff-right" class="tool-area" style="min-height: 10rem" placeholder="粘贴修改后的文本…"></textarea>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2"><input id="diff-ignore-case" type="checkbox" class="rounded border-slate-300"> 忽略大小写</label>
                        <label class="flex items-center gap-2"><input id="diff-ignore-space" type="checkbox" class="rounded border-slate-300"> 忽略空白差异</label>
                        <div class="flex items-center gap-2">
                            <span>粒度</span>
                            <select id="diff-mode" class="tool-select">
                                <option value="line">按行对比</option>
                                <option value="word">按词对比</option>
                            </select>
                        </div>
                        <button type="button" class="tool-chip" data-swap="#diff-left,#diff-right">交换左右</button>
                        <button type="button" class="tool-chip" data-clear="#diff-left,#diff-right">清空</button>
                    </div>

                    <div id="diff-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">差异统计</h2>
                    <div id="diff-stats" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">对比结果</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#diff-output">复制</button>
                            <button type="button" class="tool-chip" data-download="#diff-output" data-filename="diff.txt">下载</button>
                        </div>
                    </div>
                    <div id="diff-rows" class="mt-3 max-h-[26rem] space-y-0.5 overflow-auto font-mono text-[13px]"></div>
                    <pre id="diff-output" data-output class="tool-output mt-3 hidden"></pre>
                </section>
            </div>

            {{-- 行处理 --}}
            <div data-panel="lines" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="lines-input" class="tool-label mb-0">输入文本</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="lines" data-sample-target="#lines-input">示例数据</button>
                            <button type="button" class="tool-chip" data-clear="#lines-input">清空</button>
                        </div>
                    </div>
                    <textarea id="lines-input" class="tool-area mt-2" style="min-height: 9rem" placeholder="每行一条数据…"></textarea>
                    <div id="lines-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">重复行统计</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2"><input id="repeat-case" type="checkbox" class="rounded border-slate-300"> 忽略大小写</label>
                        <label class="flex items-center gap-2">最少出现次数
                            <input id="repeat-min" type="number" min="1" value="1" class="tool-input w-20">
                        </label>
                        <button type="button" id="repeat-run" class="tool-btn tool-btn-sm">统计</button>
                    </div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">行长度过滤</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2">最短
                            <input id="length-min" type="number" min="0" value="0" class="tool-input w-20">
                        </label>
                        <label class="flex items-center gap-2">最长
                            <input id="length-max" type="number" min="0" value="80" class="tool-input w-24">
                        </label>
                        <div class="flex items-center gap-2">
                            <span>模式</span>
                            <select id="length-mode" class="tool-select">
                                <option value="keep">保留符合长度的行</option>
                                <option value="drop">剔除符合长度的行</option>
                            </select>
                        </div>
                        <button type="button" id="length-run" class="tool-btn tool-btn-sm">过滤</button>
                    </div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">文本分割</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <div class="flex items-center gap-2">
                            <span>方式</span>
                            <select id="split-mode" class="tool-select">
                                <option value="fixed">按固定字符数</option>
                                <option value="lines">按行数分组</option>
                                <option value="delimiter">按分隔符</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-2">长度 / 行数
                            <input id="split-size" type="number" min="1" value="500" class="tool-input w-24">
                        </label>
                        <label class="flex items-center gap-2">分隔符
                            <input id="split-delimiter" class="tool-input w-24" value=",">
                        </label>
                        <label class="flex items-center gap-2">前缀
                            <input id="split-prefix" class="tool-input w-24" placeholder="可留空">
                        </label>
                        <label class="flex items-center gap-2">后缀
                            <input id="split-suffix" class="tool-input w-24" placeholder="可留空">
                        </label>
                        <button type="button" id="split-run" class="tool-btn tool-btn-sm">分割</button>
                    </div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">行拼接</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <div class="flex items-center gap-2">
                            <span>目标格式</span>
                            <select id="join-mode" class="tool-select">
                                <option value="quote">带引号逗号分隔</option>
                                <option value="csv">CSV 单元格</option>
                                <option value="sql-in">SQL IN 条件</option>
                                <option value="sql-insert">SQL INSERT 语句</option>
                                <option value="json">JSON 数组</option>
                                <option value="js-array">JS 数组</option>
                                <option value="php">PHP 数组</option>
                                <option value="markdown">Markdown 列表</option>
                                <option value="table">Markdown 表格</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <span>引号</span>
                            <select id="join-quote" class="tool-select">
                                <option value="'">单引号 '</option>
                                <option value="&quot;">双引号 "</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-2">表名
                            <input id="join-table" class="tool-input w-32" value="users">
                        </label>
                        <label class="flex items-center gap-2">字段
                            <input id="join-column" class="tool-input w-24" value="name">
                        </label>
                        <button type="button" id="join-run" class="tool-btn tool-btn-sm">拼接</button>
                    </div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">处理结果</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#lines-output">复制</button>
                            <button type="button" class="tool-chip" data-download="#lines-output" data-filename="text.txt">下载</button>
                            <button type="button" class="tool-chip" data-swap="#lines-output,#lines-input">用作输入</button>
                        </div>
                    </div>
                    <pre id="lines-output" data-output class="tool-output mt-2" style="min-height: 10rem"></pre>
                </section>
            </div>

            {{-- 统计与转换 --}}
            <div data-panel="convert" class="hidden space-y-5">
                <section class="tool-card">
                    <label for="detail-input" class="tool-label">字数与内容统计</label>
                    <textarea id="detail-input" class="tool-area mt-2" style="min-height: 9rem" placeholder="粘贴需要统计的文本…"></textarea>
                    <div id="detail-stats" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6"></div>
                    <p id="detail-time" class="tool-hint"></p>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">转义 / 反转义</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <select id="escape-style" class="tool-select">
                                <option value="c">C / Java 风格（\n \t \\）</option>
                                <option value="json">JSON 字符串</option>
                                <option value="csv">CSV 字段</option>
                                <option value="regex">正则表达式转义</option>
                                <option value="html">HTML 实体</option>
                            </select>
                            <label class="flex items-center gap-2 text-sm text-slate-600"><input id="escape-unicode" type="checkbox" class="rounded border-slate-300"> 非 ASCII 转 \uXXXX</label>
                            <button type="button" id="escape-run" class="tool-btn tool-btn-sm">转义</button>
                            <button type="button" id="unescape-run" class="tool-btn-ghost tool-btn-sm">反转义</button>
                        </div>
                    </div>
                    <textarea id="escape-input" class="tool-area mt-2" style="min-height: 7rem" placeholder="输入需要转义的内容，反转义时可直接粘贴 &#34;\n&#34; 这类字面量…"></textarea>
                    <pre id="escape-output" data-output class="tool-output mt-3" style="min-height: 6rem"></pre>
                    <div id="escape-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">标点转换</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-punct="en">中文标点 → 英文</button>
                            <button type="button" class="tool-btn-ghost tool-btn-sm" data-punct="cn">英文标点 → 中文</button>
                        </div>
                    </div>
                    <textarea id="punct-input" class="tool-area mt-2" style="min-height: 6rem" placeholder="输入包含标点的文本…"></textarea>
                    <pre id="punct-output" data-output class="tool-output mt-3" style="min-height: 5rem"></pre>
                </section>
            </div>

            {{-- 目录树 / 键值对 --}}
            <div data-panel="tree" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="tree-input" class="tool-label mb-0">路径列表（每行一个）</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="tree" data-sample-target="#tree-input">示例路径</button>
                            <button type="button" class="tool-chip" data-clear="#tree-input">清空</button>
                        </div>
                    </div>
                    <textarea id="tree-input" class="tool-area mt-2" style="min-height: 9rem" placeholder="src/app/Http/Controllers/HomeController.php"></textarea>
                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2"><input id="tree-sort" type="checkbox" checked class="rounded border-slate-300"> 目录优先并排序</label>
                        <label class="flex items-center gap-2"><input id="tree-files" type="checkbox" checked class="rounded border-slate-300"> 显示文件名</label>
                        <button type="button" id="tree-run" class="tool-btn tool-btn-sm">生成目录树</button>
                        <button type="button" class="tool-chip" data-copy="#tree-output">复制</button>
                    </div>
                    <pre id="tree-output" data-output class="tool-output mt-3" style="min-height: 9rem"></pre>
                    <div id="tree-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="kv-input" class="tool-label mb-0">键值对（每行一条）</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="kv" data-sample-target="#kv-input">示例</button>
                            <button type="button" class="tool-chip" data-clear="#kv-input">清空</button>
                        </div>
                    </div>
                    <textarea id="kv-input" class="tool-area mt-2" style="min-height: 8rem" placeholder="app_name=My Blog&#10;debug=true&#10;timeout=30"></textarea>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <div class="flex items-center gap-2">
                            <span>目标格式</span>
                            <select id="kv-format" class="tool-select">
                                <option value="json">JSON 对象</option>
                                <option value="ts">TypeScript 接口</option>
                                <option value="js-const">JS 常量</option>
                                <option value="php">PHP 数组</option>
                                <option value="env">.env 配置</option>
                                <option value="sql">SQL UPDATE</option>
                                <option value="yaml">YAML</option>
                                <option value="markdown">Markdown 表格</option>
                            </select>
                        </div>
                        <label class="flex items-center gap-2">分隔符
                            <input id="kv-separator" class="tool-input w-16" value="=">
                        </label>
                        <label class="flex items-center gap-2">缩进
                            <select id="kv-indent" class="tool-select">
                                <option value="2">2 空格</option>
                                <option value="4">4 空格</option>
                            </select>
                        </label>
                        <button type="button" id="kv-run" class="tool-btn tool-btn-sm">转换</button>
                        <button type="button" class="tool-chip" data-copy="#kv-output">复制</button>
                    </div>

                    <pre id="kv-output" data-output class="tool-output mt-3" style="min-height: 9rem"></pre>
                    <div id="kv-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 正则测试 --}}
            <div data-panel="regex" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[16rem] flex-1">
                            <label for="regex-pattern" class="tool-label">正则表达式</label>
                            <input id="regex-pattern" class="tool-input font-mono" value="(\w+)@(\w+)\.com" placeholder="例如 \d{4}-\d{2}-\d{2}">
                        </div>
                        <div>
                            <label for="regex-flags" class="tool-label">标志</label>
                            <input id="regex-flags" class="tool-input w-24 font-mono" value="g">
                        </div>
                    </div>

                    <label for="regex-input" class="tool-label mt-3">测试文本</label>
                    <textarea id="regex-input" class="tool-area mt-2" style="min-height: 8rem">联系方式：admin@example.com，销售 sales@shop.com，支持 help@site.com</textarea>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2">替换为
                            <input id="regex-replacement" class="tool-input w-40 font-mono" value="[$1]">
                        </label>
                        <label class="flex items-center gap-2"><input id="regex-swap" type="checkbox" class="rounded border-slate-300"> $ 与 \ 位置互换（PHP / Java 风格）</label>
                    </div>

                    <div id="regex-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">匹配高亮</h2>
                    <div id="regex-highlight" class="mt-3 whitespace-pre-wrap break-words rounded-xl border border-slate-200 bg-slate-50 p-3.5 font-mono text-[13px] leading-relaxed text-slate-700"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">匹配详情</label>
                        <button type="button" class="tool-chip" data-copy="#regex-output">复制</button>
                    </div>
                    <pre id="regex-output" data-output class="tool-output mt-2" style="min-height: 7rem"></pre>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">替换结果</label>
                        <button type="button" class="tool-chip" data-copy="#regex-replaced">复制</button>
                    </div>
                    <pre id="regex-replaced" data-output class="tool-output mt-2" style="min-height: 6rem"></pre>
                </section>
            </div>
        </div>
    </div>
@endsection
