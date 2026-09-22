@extends('layouts.site')

@section('title', 'PDF 工具')
@section('description', '在线合并、拆分 PDF，添加文字或图片水印，设置打开密码与权限加密，以及把图片与文本文件转成 PDF。')

@push('vite')
    @vite('resources/js/tools/pdf.js')
@endpush

@section('content')
    @php
        $uploadLimit = (string) ini_get('upload_max_filesize');
        $postLimit = (string) ini_get('post_max_size');
    @endphp

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">PDF 工具</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">PDF 工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            合并 / 拆分 / 水印 / 加密 / 转 PDF，全部在服务端完成；处理结果下载后立即从服务器删除。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool data-endpoint="{{ route('api.tools.pdf') }}" class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="merge">合并</button>
                <button type="button" class="tool-tab" data-tab="split">拆分</button>
                <button type="button" class="tool-tab" data-tab="watermark">水印</button>
                <button type="button" class="tool-tab" data-tab="encrypt">加密</button>
                <button type="button" class="tool-tab" data-tab="convert">转 PDF</button>
            </div>

            {{-- 合并 --}}
            <div data-panel="merge" class="space-y-5">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="pdf-merge-files" class="tool-label">选择 PDF 文件（至少 2 个）</label>
                        <input id="pdf-merge-files" type="file" accept="application/pdf,.pdf" multiple
                               class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                        <p class="tool-hint">按住 Ctrl / ⌘ 多选，合并顺序即文件选择的先后顺序。</p>
                    </div>

                    <div>
                        <label for="pdf-merge-name" class="tool-label">输出文件名（可留空）</label>
                        <input id="pdf-merge-name" type="text" maxlength="80" placeholder="例如：合同合集"
                               class="tool-input">
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-btn" data-pdf-run="merge">开始合并</button>
                        <button type="button" class="tool-chip" data-pdf-reset>清空选择</button>
                    </div>

                    <p data-pdf-feedback class="hidden"></p>
                </section>
            </div>

            {{-- 拆分 --}}
            <div data-panel="split" class="hidden space-y-5">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="pdf-split-file" class="tool-label">选择 PDF 文件</label>
                        <input id="pdf-split-file" type="file" accept="application/pdf,.pdf"
                               class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="pdf-split-mode" class="tool-label">拆分方式</label>
                            <select id="pdf-split-mode" class="tool-select w-full">
                                <option value="each" selected>每页一个文件（打包 ZIP）</option>
                                <option value="chunk">每 N 页一个文件（打包 ZIP）</option>
                                <option value="range">只提取指定页（单个 PDF）</option>
                            </select>
                        </div>

                        <div data-split-field="chunk" class="hidden">
                            <label for="pdf-split-size" class="tool-label">每份页数</label>
                            <input id="pdf-split-size" type="number" min="1" max="100" value="2" class="tool-input">
                        </div>

                        <div data-split-field="range" class="hidden">
                            <label for="pdf-split-pages" class="tool-label">页码范围</label>
                            <input id="pdf-split-pages" type="text" maxlength="200" placeholder="例如：1-3,5,7-9"
                                   class="tool-input">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-btn" data-pdf-run="split">开始拆分</button>
                        <button type="button" class="tool-chip" data-pdf-reset>清空选择</button>
                    </div>

                    <p data-pdf-feedback class="hidden"></p>
                </section>
            </div>

            {{-- 水印 --}}
            <div data-panel="watermark" class="hidden space-y-5">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="pdf-wm-file" class="tool-label">选择 PDF 文件</label>
                        <input id="pdf-wm-file" type="file" accept="application/pdf,.pdf"
                               class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="pdf-wm-type" class="tool-label">水印类型</label>
                            <select id="pdf-wm-type" class="tool-select w-full">
                                <option value="text" selected>文字水印</option>
                                <option value="image">图片水印</option>
                            </select>
                        </div>

                        <div>
                            <label for="pdf-wm-position" class="tool-label">水印位置</label>
                            <select id="pdf-wm-position" class="tool-select w-full">
                                <option value="center" selected>正中间</option>
                                <option value="bottom-right">右下角</option>
                                <option value="bottom-left">左下角</option>
                                <option value="top-left">左上角</option>
                                <option value="top-right">右上角</option>
                                <option value="bottom">底部居中</option>
                                <option value="top">顶部居中</option>
                                <option value="left">左侧居中</option>
                                <option value="right">右侧居中</option>
                            </select>
                        </div>

                        <div>
                            <label for="pdf-wm-pages" class="tool-label">页码范围（留空为全部）</label>
                            <input id="pdf-wm-pages" type="text" maxlength="200" placeholder="例如：1-3,5"
                                   class="tool-input">
                        </div>

                        <div>
                            <label for="pdf-wm-margin" class="tool-label">边距（mm）</label>
                            <input id="pdf-wm-margin" type="number" min="0" max="80" value="12" class="tool-input">
                        </div>
                    </div>

                    {{-- 文字水印 --}}
                    <div data-wm-panel="text" class="space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="pdf-wm-text" class="tool-label">水印文字</label>
                                <input id="pdf-wm-text" type="text" maxlength="100" value="内部资料 请勿外传"
                                       class="tool-input">
                            </div>

                            <div>
                                <label for="pdf-wm-size" class="tool-label">字号（pt）</label>
                                <input id="pdf-wm-size" type="number" min="6" max="200" value="34" class="tool-input">
                            </div>

                            <div>
                                <label for="pdf-wm-color" class="tool-label">文字颜色</label>
                                <input id="pdf-wm-color" type="color" value="#d81b1b"
                                       class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                            </div>

                            <div>
                                <label for="pdf-wm-angle" class="tool-label">旋转角度（度）</label>
                                <input id="pdf-wm-angle" type="number" min="-90" max="90" value="45" class="tool-input">
                            </div>

                            <label class="flex items-center gap-2.5 self-end pb-2 text-sm text-slate-600">
                                <input id="pdf-wm-tile" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                                平铺整页（防截取）
                            </label>
                        </div>
                    </div>

                    {{-- 图片水印 --}}
                    <div data-wm-panel="image" class="hidden space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="pdf-wm-image" class="tool-label">水印图片（建议透明 PNG）</label>
                                <input id="pdf-wm-image" type="file" accept="image/*"
                                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            </div>

                            <div>
                                <label for="pdf-wm-scale" class="tool-label">宽度占页面（%）</label>
                                <input id="pdf-wm-scale" type="number" min="1" max="100" value="25" class="tool-input">
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="pdf-wm-opacity" class="tool-label">不透明度：<span id="pdf-wm-opacity-label">25</span>%</label>
                            <input id="pdf-wm-opacity" type="range" min="2" max="100" step="1" value="25"
                                   class="w-full accent-indigo-600">
                        </div>

                        <label class="flex items-center gap-2.5 self-end pb-2 text-sm text-slate-600">
                            <input id="pdf-wm-skip-first" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                            跳过封面（第 1 页）
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-btn" data-pdf-run="watermark">添加水印</button>
                        <button type="button" class="tool-chip" data-pdf-reset>清空选择</button>
                    </div>

                    <p data-pdf-feedback class="hidden"></p>
                </section>
            </div>

            {{-- 加密 --}}
            <div data-panel="encrypt" class="hidden space-y-5">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="pdf-enc-file" class="tool-label">选择 PDF 文件</label>
                        <input id="pdf-enc-file" type="file" accept="application/pdf,.pdf"
                               class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                        <p class="tool-hint">已加密的 PDF 无法再次处理，请先去掉原有密码。</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="pdf-enc-user" class="tool-label">打开密码（至少 4 位）</label>
                            <input id="pdf-enc-user" type="text" maxlength="64" autocomplete="off"
                                   placeholder="查看文档时需要输入" class="tool-input">
                        </div>

                        <div>
                            <label for="pdf-enc-owner" class="tool-label">所有者密码（可留空）</label>
                            <input id="pdf-enc-owner" type="text" maxlength="64" autocomplete="off"
                                   placeholder="留空则自动生成" class="tool-input">
                        </div>

                        <div>
                            <label for="pdf-enc-mode" class="tool-label">加密强度</label>
                            <select id="pdf-enc-mode" class="tool-select w-full">
                                @foreach (config('pdf_tools.encryption_modes') as $mode => $label)
                                    <option value="{{ $mode }}" @selected($loop->first)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-2 sm:col-span-2">
                            <span class="tool-label">允许的操作</span>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <label class="flex items-center gap-2.5 text-sm text-slate-600">
                                    <input id="pdf-enc-print" type="checkbox" checked
                                           class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                                    允许打印
                                </label>
                                <label class="flex items-center gap-2.5 text-sm text-slate-600">
                                    <input id="pdf-enc-copy" type="checkbox"
                                           class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                                    允许复制内容
                                </label>
                                <label class="flex items-center gap-2.5 text-sm text-slate-600">
                                    <input id="pdf-enc-modify" type="checkbox"
                                           class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                                    允许修改
                                </label>
                                <label class="flex items-center gap-2.5 text-sm text-slate-600">
                                    <input id="pdf-enc-forms" type="checkbox" checked
                                           class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                                    允许填写表单
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-btn" data-pdf-run="encrypt">加密并下载</button>
                        <button type="button" class="tool-chip" data-pdf-reset>清空选择</button>
                    </div>

                    <p data-pdf-feedback class="hidden"></p>
                </section>
            </div>

            {{-- 转 PDF --}}
            <div data-panel="convert" class="hidden space-y-5">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="pdf-conv-files" class="tool-label">选择图片或文本文件（可多选）</label>
                        <input id="pdf-conv-files" type="file" multiple
                               accept="image/*,.txt,.md,.csv,.json,.log,.ini,.yml,.yaml"
                               class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                        <p class="tool-hint">
                            图片（JPG / PNG / WebP / GIF / BMP）每张一页；文本（TXT / MD / CSV / JSON / LOG）自动换行分页。
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="pdf-conv-page-size" class="tool-label">页面尺寸</label>
                            <select id="pdf-conv-page-size" class="tool-select w-full">
                                <option value="auto" selected>自适应（图片按原比例）</option>
                                <option value="A4">A4</option>
                                <option value="A5">A5</option>
                                <option value="Letter">Letter</option>
                            </select>
                        </div>

                        <div>
                            <label for="pdf-conv-orientation" class="tool-label">页面方向</label>
                            <select id="pdf-conv-orientation" class="tool-select w-full">
                                <option value="auto" selected>自动</option>
                                <option value="portrait">纵向</option>
                                <option value="landscape">横向</option>
                            </select>
                        </div>

                        <div>
                            <label for="pdf-conv-margin" class="tool-label">页边距（mm）</label>
                            <input id="pdf-conv-margin" type="number" min="0" max="50" value="10" class="tool-input">
                        </div>

                        <div>
                            <label for="pdf-conv-font-size" class="tool-label">文本字号（pt）</label>
                            <input id="pdf-conv-font-size" type="number" min="6" max="36" value="11" class="tool-input">
                        </div>

                        <div class="sm:col-span-2">
                            <label for="pdf-conv-name" class="tool-label">输出文件名（可留空）</label>
                            <input id="pdf-conv-name" type="text" maxlength="80" placeholder="例如：资料汇编"
                                   class="tool-input">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-btn" data-pdf-run="convert">生成 PDF</button>
                        <button type="button" class="tool-chip" data-pdf-reset>清空选择</button>
                    </div>

                    <p data-pdf-feedback class="hidden"></p>
                </section>
            </div>

            {{-- 处理结果 --}}
            <section class="tool-card space-y-3">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-sm font-semibold text-slate-800">处理结果</h2>
                    <span data-pdf-state class="text-[11px] text-slate-400">尚未处理</span>
                </div>

                <div data-pdf-result class="hidden flex-wrap items-center gap-3">
                    <button type="button" class="tool-btn" data-pdf-download>下载文件</button>
                    <span data-pdf-summary class="text-xs leading-relaxed text-slate-500"></span>
                </div>

                <p data-pdf-empty class="text-xs text-slate-400">
                    处理完成后会自动开始下载，也可以在这里再次下载。
                </p>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 上传的文件与处理结果仅用于本次操作，结果文件在下载完成后立即从服务器删除，不做长期保存。</p>
                <p>· 加密使用 PDF 标准口令加密（AES），打开密码请自行妥善保存，遗失后无法找回。</p>
                <p>· 合并 / 拆分 / 水印只处理未加密的 PDF；已加密的文件需要先去掉密码。</p>
                <p>· 当前服务器上传限制：单文件 <code class="rounded bg-white px-1.5 py-0.5 text-xs">upload_max_filesize = {{ $uploadLimit }}</code>、
                    单次请求 <code class="rounded bg-white px-1.5 py-0.5 text-xs">post_max_size = {{ $postLimit }}</code>，
                    大文件请先压缩或提高 php.ini 配置。</p>
                <p>· 接口为 <code class="rounded bg-white px-1.5 py-0.5 text-xs">POST /api/tools/pdf</code>，限流 60 次/分钟。</p>
            </section>
        </div>
    </div>
@endsection
