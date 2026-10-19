@extends('layouts.site')

@section('title', '二维码与条形码生成 / 解析')
@section('description', '在线生成二维码并下载 PNG，支持自定义尺寸、容错级别与配色；也可识别二维码内容，并生成 EAN-13、CODE128、CODE39、UPC 等条形码。')

@push('vite')
    @vite('resources/js/tools/qrcode.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">二维码 / 条形码</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">二维码与条形码生成 / 解析</h1>
        <p class="mt-1.5 text-sm text-slate-500">二维码生成、识别与条形码生成均在浏览器本地完成，图片与内容不会上传。</p>
    </header>

    <div class="space-y-5">

        <div data-tool class="space-y-5">
            <div data-tabs class="inline-flex gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="generate">生成二维码</button>
                <button type="button" class="tool-tab" data-tab="decode">识别二维码</button>
                <button type="button" class="tool-tab" data-tab="barcode">生成条形码</button>
            </div>

            {{-- 生成 --}}
            <div data-panel="generate" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="qr-content" class="tool-label">内容（文本 / 网址 / 联系方式）</label>
                        <textarea id="qr-content" rows="4" class="tool-area" style="min-height: 7rem"
                                  placeholder="https://example.com">https://example.com</textarea>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="qr-size" class="tool-label">尺寸：<span id="qr-size-label">260 px</span></label>
                            <input id="qr-size" type="range" min="128" max="1024" step="32" value="260"
                                   class="w-full accent-indigo-600">
                        </div>

                        <div>
                            <label for="qr-level" class="tool-label">容错级别</label>
                            <select id="qr-level" class="tool-select w-full">
                                <option value="L">L（约 7%，图案最简）</option>
                                <option value="M" selected>M（约 15%，推荐）</option>
                                <option value="Q">Q（约 25%）</option>
                                <option value="H">H（约 30%，可加 Logo）</option>
                            </select>
                        </div>

                        <div>
                            <label for="qr-margin" class="tool-label">静区边距（模块数）</label>
                            <input id="qr-margin" type="number" min="0" max="8" value="2" class="tool-input">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="qr-foreground" class="tool-label">前景色</label>
                                <input id="qr-foreground" type="color" value="#0f172a"
                                       class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                            </div>
                            <div>
                                <label for="qr-background" class="tool-label">背景色</label>
                                <input id="qr-background" type="color" value="#ffffff"
                                       class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="qr-generate" class="tool-btn">重新生成</button>
                        <button type="button" id="qr-download" class="tool-btn-ghost">下载 PNG</button>
                        <button type="button" class="tool-btn-ghost" data-copy="#qr-content">复制内容</button>
                    </div>

                    <p id="qr-status" class="hidden"></p>
                </section>

                <section class="tool-card">
                    <div class="flex items-center justify-between gap-2">
                        <label class="tool-label">预览</label>
                        <span id="qr-meta" class="text-[11px] tabular-nums text-slate-400"></span>
                    </div>
                    {{-- 画布按 1:1 缩放适配卡片宽度并限高，避免大尺寸时被拉伸变形 --}}
                    <div id="qr-preview" class="mt-2 flex min-h-[15rem] items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <canvas id="qr-canvas" class="block h-auto max-h-[22rem] w-auto max-w-full rounded-lg bg-white shadow-sm"></canvas>
                    </div>
                    <p class="tool-hint">
                        预览会按比例缩放以适配版面，下载的 PNG 仍为所选尺寸（<span id="qr-size-hint">320</span> px）。
                    </p>
                </section>
            </div>

            {{-- 条形码 --}}
            <div data-panel="barcode" class="hidden grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="bc-text" class="tool-label">条码内容</label>
                        <input id="bc-text" type="text" value="6901234567892" maxlength="80" spellcheck="false"
                               class="tool-input font-mono">
                        <p class="tool-hint">EAN-13 需要 12–13 位数字；CODE128 支持字母、数字与常见符号。</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="bc-format" class="tool-label">条码类型</label>
                            <select id="bc-format" class="tool-select w-full">
                                <option value="EAN13" selected>EAN-13（商品条码）</option>
                                <option value="CODE128">CODE128（通用）</option>
                                <option value="CODE39">CODE39</option>
                                <option value="UPC">UPC-A</option>
                                <option value="ITF14">ITF-14（箱码）</option>
                                <option value="MSI">MSI</option>
                                <option value="pharmacode">Pharmacode（药品）</option>
                                <option value="codabar">Codabar</option>
                            </select>
                        </div>

                        <div>
                            <label for="bc-color" class="tool-label">条码颜色</label>
                            <input id="bc-color" type="color" value="#0f172a"
                                   class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                        </div>

                        <div>
                            <label for="bc-width" class="tool-label">条宽：<span id="bc-width-label">2 px</span></label>
                            <input id="bc-width" type="range" min="1" max="4" step="0.5" value="2"
                                   class="w-full accent-indigo-600">
                        </div>

                        <div>
                            <label for="bc-height" class="tool-label">高度：<span id="bc-height-label">80 px</span></label>
                            <input id="bc-height" type="range" min="40" max="160" step="10" value="80"
                                   class="w-full accent-indigo-600">
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input id="bc-display" type="checkbox" checked class="h-4 w-4 accent-indigo-600">
                        在条码下方显示内容
                    </label>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="bc-generate" class="tool-btn">重新生成</button>
                        <button type="button" id="bc-download-png" class="tool-btn-ghost">下载 PNG</button>
                        <button type="button" id="bc-download-svg" class="tool-btn-ghost">下载 SVG</button>
                    </div>

                    <p id="bc-status" class="hidden" role="status"></p>
                </section>

                <section class="tool-card">
                    <div class="flex items-center justify-between gap-2">
                        <label class="tool-label mb-0">条码预览</label>
                        <span id="bc-meta" class="text-[11px] text-slate-400"></span>
                    </div>
                    <div class="mt-2 flex min-h-[12rem] items-center justify-center overflow-x-auto rounded-xl border border-slate-200 bg-white p-4">
                        <svg id="bc-svg" class="max-w-full" role="img" aria-label="条形码预览"></svg>
                    </div>
                    <p class="tool-hint">SVG 可无损放大，适合印刷；PNG 按 2 倍分辨率导出。</p>
                </section>
            </div>

            {{-- 识别 --}}
            <div data-panel="decode" class="hidden grid gap-5 xl:grid-cols-[minmax(0,1fr)_20rem]">
                <section class="tool-card space-y-4">
                    <div>
                        <label for="qr-file" class="tool-label">选择二维码图片</label>
                        <input id="qr-file" type="file" accept="image/*"
                               class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                        <p class="tool-hint">也可以直接把图片拖到下方预览区，或按 Ctrl/⌘ + V 粘贴截图。</p>
                    </div>

                    <div>
                        <label class="tool-label">识别结果</label>
                        <pre id="qr-result" data-output class="tool-output" style="min-height: 6rem"></pre>
                        <p id="qr-decode-feedback" class="mt-3 hidden"></p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="qr-use-result" class="tool-btn-ghost">用作生成内容</button>
                        <button type="button" class="tool-chip" data-copy="#qr-result">复制结果</button>
                    </div>
                </section>

                <section class="tool-card">
                    <label class="tool-label">图片预览</label>
                    <div class="mt-2 flex min-h-[12rem] items-center justify-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                        <img id="qr-decode-preview" alt="二维码图片预览" class="hidden h-auto max-h-[18rem] max-w-full rounded-lg object-contain">
                        <p id="qr-preview-empty" class="text-xs text-slate-400">拖拽图片到此处也可识别</p>
                    </div>
                </section>
            </div>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 容错级别越高，二维码越密集但越不容易因遮挡而无法识别；需要在二维码中间放 Logo 时建议选 H。</p>
                <p>· 下载的 PNG 会带上所选尺寸与配色，可直接用于印刷或分享。</p>
                <p>· 图片识别依赖清晰度，倾斜或模糊时建议先裁剪出二维码区域再上传。</p>
                <p>· 条形码支持 EAN-13、CODE128、CODE39、UPC-A、ITF-14 等格式；EAN-13 可填 12 位数字由工具补校验位，也可直接填 13 位有效数字。</p>
            </section>
        </div>
    </div>
@endsection
