@extends('layouts.site')

@section('title', '图片裁剪 / 证件照 / 九宫格切图')
@section('description', '在线图片裁剪工具：自由裁剪、常用比例、一寸二寸证件照尺寸、九宫格切图，支持选择输出格式与画质，全部在浏览器本地处理。')

@push('vite')
    @vite('resources/js/tools/photo.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">图片裁剪与切图</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">图片裁剪 / 证件照 / 九宫格</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            上传一张图片，可以按比例裁剪、套用一寸 / 二寸等证件照尺寸，或切成九宫格分别下载。图片只在浏览器本地处理。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-[24rem_minmax(0,1fr)]">
            <section class="tool-card space-y-4">
                <div>
                    <label for="pc-file" class="tool-label">选择图片</label>
                    <input id="pc-file" type="file" accept="image/*"
                           class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                    <p id="pc-meta" class="tool-hint"></p>
                </div>

                <div class="pc-preview min-h-56">
                    <img id="pc-original" alt="原图预览" class="hidden max-h-64 max-w-full rounded-lg">
                    <p id="pc-empty" class="text-center text-xs leading-relaxed text-slate-400">
                        选择图片后在这里预览<br>原图不会上传
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pc-format" class="tool-label">输出格式</label>
                        <select id="pc-format" class="tool-input">
                            <option value="jpeg" selected>JPEG</option>
                            <option value="png">PNG（保留透明）</option>
                        </select>
                    </div>
                    <div>
                        <label for="pc-quality" class="tool-label">画质：<span id="pc-quality-label">92%</span></label>
                        <input id="pc-quality" type="range" min="50" max="100" step="1" value="92"
                               class="mt-3 w-full accent-indigo-600">
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="pc-reset" class="tool-btn-ghost">清空图片</button>
                </div>

                <p id="pc-status" class="hidden" role="status"></p>
            </section>

            <section class="space-y-5">
                <div data-tabs class="inline-flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                    <button type="button" class="tool-tab tool-tab-active" data-tab="crop">自由裁剪</button>
                    <button type="button" class="tool-tab" data-tab="id">证件照</button>
                    <button type="button" class="tool-tab" data-tab="grid">九宫格切图</button>
                </div>

                <div data-panel="crop" class="grid gap-5 xl:grid-cols-[18rem_minmax(0,1fr)]">
                    <div class="tool-card space-y-4">
                        <div>
                            <label for="pc-aspect" class="tool-label">裁剪比例</label>
                            <select id="pc-aspect" class="tool-input">
                                <option value="free" selected>自由 / 按宽高</option>
                                <option value="1:1">1 : 1</option>
                                <option value="4:3">4 : 3</option>
                                <option value="3:4">3 : 4</option>
                                <option value="16:9">16 : 9</option>
                                <option value="9:16">9 : 16</option>
                            </select>
                        </div>

                        <div>
                            <label for="pc-position" class="tool-label">取景位置</label>
                            <select id="pc-position" class="tool-input">
                                <option value="center" selected>居中</option>
                                <option value="top">顶部</option>
                                <option value="bottom">底部</option>
                                <option value="left">左侧</option>
                                <option value="right">右侧</option>
                                <option value="top-left">左上</option>
                                <option value="top-right">右上</option>
                                <option value="bottom-left">左下</option>
                                <option value="bottom-right">右下</option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="pc-width" class="tool-label">宽度（px）</label>
                                <input id="pc-width" type="number" min="8" max="5000" placeholder="自动" class="tool-input">
                            </div>
                            <div>
                                <label for="pc-height" class="tool-label">高度（px）</label>
                                <input id="pc-height" type="number" min="8" max="5000" placeholder="自动" class="tool-input">
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="pc-crop-generate" class="tool-btn">生成预览</button>
                            <button type="button" id="pc-crop-download" class="tool-btn-ghost" disabled>下载裁剪图</button>
                        </div>

                        <p class="tool-hint">只填一边时按原图比例自动补另一边；留空则输出裁剪区域的原尺寸。</p>
                    </div>

                    <div class="tool-card">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold text-slate-900">裁剪预览</h2>
                            <span class="text-xs text-slate-400">实际尺寸以输出为准</span>
                        </div>
                        <div class="pc-preview mt-3">
                            <canvas id="pc-crop-canvas" class="hidden max-h-[28rem] w-auto max-w-full rounded-lg bg-white shadow-sm"></canvas>
                        </div>
                    </div>
                </div>

                <div data-panel="id" class="hidden grid gap-5 xl:grid-cols-[18rem_minmax(0,1fr)]">
                    <div class="tool-card space-y-4">
                        <div>
                            <label for="pc-id-preset" class="tool-label">证件照规格（300 DPI）</label>
                            <select id="pc-id-preset" class="tool-input"></select>
                        </div>

                        <div>
                            <label for="pc-id-position" class="tool-label">取景位置</label>
                            <select id="pc-id-position" class="tool-input">
                                <option value="center" selected>居中</option>
                                <option value="top">顶部（保留头部）</option>
                                <option value="bottom">底部</option>
                            </select>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="pc-id-download" class="tool-btn" disabled>下载证件照</button>
                        </div>

                        <p class="tool-hint">按所选规格从原图居中取景并缩放到标准像素；换底色建议先用图片处理工具抠图。</p>
                    </div>

                    <div class="tool-card">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold text-slate-900">证件照预览</h2>
                            <span class="text-xs text-slate-400">一寸 / 二寸等常用规格</span>
                        </div>
                        <div class="pc-preview mt-3 min-h-72">
                            <canvas id="pc-id-canvas" class="hidden max-h-[28rem] w-auto max-w-full rounded-lg bg-white shadow-sm"></canvas>
                        </div>
                    </div>
                </div>

                <div data-panel="grid" class="hidden space-y-4">
                    <div class="tool-card">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">九宫格切图</h2>
                                <p class="mt-1 text-xs text-slate-400">把原图均分成 3×3 共 9 张，适合朋友圈、小红书拼图。</p>
                            </div>
                            <button type="button" id="pc-grid-download" class="tool-btn-ghost" disabled>下载全部 9 张</button>
                        </div>

                        <p id="pc-grid-empty" class="mt-6 rounded-xl border border-dashed border-slate-300 px-4 py-10 text-center text-xs text-slate-400">
                            先选择图片，切图会自动生成。
                        </p>

                        <div id="pc-grid" class="mt-3 grid grid-cols-3 gap-2 sm:gap-3"></div>
                    </div>
                </div>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 裁剪与切图都用 Canvas 在本地完成，图片不会离开浏览器；关闭页面后不会保留任何文件。</p>
            <p>· 证件照像素按 300 DPI 换算：一寸 295×413、二寸 413×579，具体要求以办理机构为准。</p>
            <p>· 九宫格按原图尺寸均分，若原图不是 3 的倍数，最右侧 / 最下方会有 1–2 像素取舍。</p>
            <p>· 浏览器通常不允许一次静默下载多个文件，选择「下载全部」后请允许本站保存多个文件。</p>
        </section>
    </div>
@endsection
