@extends('layouts.site')

@section('title', '图片处理 - 压缩、水印、裁剪、转 WebP / ICO 与 EXIF')
@section('description', '在线压缩优化图片、裁剪尺寸、添加文字或图片水印，也能按比例裁剪、套用证件照规格、切成九宫格、批量转 WebP、生成 favicon.ico，并查看照片 EXIF 信息。')

@push('vite')
    @vite('resources/js/tools/image.js')
    @vite('resources/js/tools/photo.js')
    @vite('resources/js/tools/image-webp.js')
    @vite('resources/js/tools/favicon.js')
    @vite('resources/js/tools/exif.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">图片处理</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">图片处理</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            按顶部分类切换功能：压缩优化与尺寸裁剪、水印在服务端完成，结果只在临时目录停留一次下载的时间；自由裁剪、证件照与九宫格切图全部在浏览器本地完成。
        </p>
    </header>

    <div class="space-y-5">

        {{-- 图片处理的下级分类：压缩、裁剪、证件照、九宫格共用一条标签条，切换由 shared.js 的 initTabs() 负责 --}}
        <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
            <button type="button" class="tool-tab tool-tab-active" data-tab="compress">压缩与水印</button>
            <button type="button" class="tool-tab" data-tab="crop">自由裁剪</button>
            <button type="button" class="tool-tab" data-tab="id">证件照</button>
            <button type="button" class="tool-tab" data-tab="grid">九宫格切图</button>
            <button type="button" class="tool-tab" data-tab="webp">转 WebP</button>
            <button type="button" class="tool-tab" data-tab="ico">转 ICO</button>
            <button type="button" class="tool-tab" data-tab="exif">EXIF 查看</button>
        </div>

        <div data-tool="image" data-endpoint="{{ route('api.tools.image') }}" class="space-y-5">
            <div data-panel="compress" class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                <div class="space-y-5">
                    {{-- 选择图片 + 操作按钮 --}}
                    <section class="tool-card space-y-4">
                        <div>
                            <label for="img-file" class="tool-label">选择图片</label>
                            <input id="img-file" type="file" accept="image/*"
                                   class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            <p class="tool-hint">
                                也可以把图片拖到右侧「原图」区域，或按 Ctrl/⌘ + V 粘贴。
                                支持 JPG / PNG / WebP / GIF / BMP / AVIF，单张上限约 {{ round(config('image_tools.max_kb') / 1024) }} MB。
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="img-run" class="tool-btn" disabled>开始处理</button>
                            <button type="button" id="img-download" class="tool-btn-ghost" disabled>下载结果</button>
                            <button type="button" id="img-reset" class="tool-btn-ghost">重置</button>
                        </div>

                        <p id="img-status" class="hidden"></p>
                    </section>

                    {{-- 压缩优化 --}}
                    <section class="tool-card space-y-4">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h2 class="text-sm font-semibold text-slate-800">压缩优化</h2>
                            <span class="text-[11px] text-slate-400">intervention/image · spatie/laravel-image-optimizer</span>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="img-format" class="tool-label">输出格式</label>
                                <select id="img-format" class="tool-select w-full">
                                    <option value="auto" selected>保持原格式</option>
                                    <option value="jpeg">JPEG（照片体积最小）</option>
                                    <option value="png">PNG（无损 / 透明）</option>
                                    <option value="webp">WebP（网页首选）</option>
                                    <option value="gif">GIF（动图）</option>
                                </select>
                            </div>

                            <div>
                                <label for="img-quality" class="tool-label">质量：<span id="img-quality-label">82</span></label>
                                <input id="img-quality" type="range" min="20" max="100" step="1" value="82"
                                       class="w-full accent-indigo-600">
                            </div>

                            <div>
                                <label for="img-max-width" class="tool-label">最大宽度（px，可留空）</label>
                                <input id="img-max-width" type="number" min="16" max="12000" placeholder="例如 1920"
                                       class="tool-input">
                            </div>

                            <div>
                                <label for="img-max-height" class="tool-label">最大高度（px，可留空）</label>
                                <input id="img-max-height" type="number" min="16" max="12000" placeholder="例如 1080"
                                       class="tool-input">
                            </div>
                        </div>

                        <p class="tool-hint">
                            质量只对 JPEG / WebP / AVIF 生效；最大宽高按等比缩放，只缩小不放大。
                            服务器装了 jpegoptim、pngquant 等命令行工具时会再自动多压一遍。
                        </p>
                    </section>

                    {{-- 裁剪 --}}
                    <section class="tool-card space-y-4">
                        <label class="flex items-center gap-2.5 text-sm font-semibold text-slate-800">
                            <input id="img-crop-enabled" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                            裁剪 / 调整尺寸
                        </label>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="img-crop-width" class="tool-label">目标宽度（px）</label>
                                <input id="img-crop-width" type="number" min="8" max="12000" placeholder="例如 800"
                                       class="tool-input">
                            </div>

                            <div>
                                <label for="img-crop-height" class="tool-label">目标高度（px）</label>
                                <input id="img-crop-height" type="number" min="8" max="12000" placeholder="例如 800"
                                       class="tool-input">
                            </div>

                            <div>
                                <label for="img-crop-mode" class="tool-label">裁剪方式</label>
                                <select id="img-crop-mode" class="tool-select w-full">
                                    <option value="cover" selected>裁剪填充（铺满目标尺寸）</option>
                                    <option value="contain">等比留白（完整显示，其余补白）</option>
                                    <option value="stretch">拉伸变形（填满目标尺寸）</option>
                                </select>
                            </div>

                            <div>
                                <label for="img-crop-position" class="tool-label">裁剪位置</label>
                                <select id="img-crop-position" class="tool-select w-full">
                                    <option value="center" selected>居中</option>
                                    <option value="top">顶部居中</option>
                                    <option value="bottom">底部居中</option>
                                    <option value="left">左侧居中</option>
                                    <option value="right">右侧居中</option>
                                    <option value="top-left">左上角</option>
                                    <option value="top-right">右上角</option>
                                    <option value="bottom-left">左下角</option>
                                    <option value="bottom-right">右下角</option>
                                </select>
                            </div>
                        </div>

                        <p class="tool-hint">宽高都填时按上面的方式裁剪；只填一个时按该方向等比缩放（不放大）。</p>
                    </section>

                    {{-- 水印 --}}
                    <section class="tool-card space-y-4">
                        <label class="flex items-center gap-2.5 text-sm font-semibold text-slate-800">
                            <input id="img-wm-enabled" type="checkbox" class="h-4 w-4 rounded border-slate-300 accent-indigo-600">
                            添加水印
                        </label>

                        <div>
                            <label for="img-wm-type" class="tool-label">水印类型</label>
                            <select id="img-wm-type" class="tool-select w-full">
                                <option value="text" selected>文字水印</option>
                                <option value="image">图片水印</option>
                            </select>
                        </div>

                        {{-- 文字水印 --}}
                        <div data-wm-panel="text" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label for="img-wm-text" class="tool-label">水印文字</label>
                                    <input id="img-wm-text" type="text" maxlength="120" placeholder="例如：© 我的博客"
                                           class="tool-input">
                                </div>

                                <div>
                                    <label for="img-wm-size" class="tool-label">字号（占图片宽度 %）</label>
                                    <input id="img-wm-size" type="number" min="1" max="30" value="4" class="tool-input">
                                </div>

                                <div>
                                    <label for="img-wm-color" class="tool-label">文字颜色</label>
                                    <input id="img-wm-color" type="color" value="#ffffff"
                                           class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                                </div>
                            </div>

                            <p class="tool-hint">中文水印需要服务器上有可用字体，可通过 .env 的 IMAGE_TOOLS_FONT 指定字体文件路径。</p>
                        </div>

                        {{-- 图片水印 --}}
                        <div data-wm-panel="image" class="hidden space-y-4">
                            <div>
                                <label for="img-wm-file" class="tool-label">水印图片（建议透明 PNG）</label>
                                <input id="img-wm-file" type="file" accept="image/*"
                                       class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            </div>

                            <div>
                                <label for="img-wm-scale" class="tool-label">水印宽度（占原图宽度 %）</label>
                                <input id="img-wm-scale" type="number" min="1" max="100" value="20" class="tool-input">
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="img-wm-position" class="tool-label">水印位置</label>
                                <select id="img-wm-position" class="tool-select w-full">
                                    <option value="bottom-right" selected>右下角</option>
                                    <option value="bottom-left">左下角</option>
                                    <option value="top-left">左上角</option>
                                    <option value="top-right">右上角</option>
                                    <option value="bottom">底部居中</option>
                                    <option value="top">顶部居中</option>
                                    <option value="left">左侧居中</option>
                                    <option value="right">右侧居中</option>
                                    <option value="center">正中间</option>
                                </select>
                            </div>

                            <div>
                                <label for="img-wm-margin" class="tool-label">边距（px）</label>
                                <input id="img-wm-margin" type="number" min="0" max="500" value="24" class="tool-input">
                            </div>

                            <div class="sm:col-span-2">
                                <label for="img-wm-opacity" class="tool-label">不透明度：<span id="img-wm-opacity-label">70</span>%</label>
                                <input id="img-wm-opacity" type="range" min="5" max="100" step="5" value="70"
                                       class="w-full accent-indigo-600">
                            </div>
                        </div>
                    </section>
                </div>

                {{-- 右侧预览 --}}
                <div class="space-y-5">
                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="tool-label mb-0">原图</span>
                            <span id="img-source-meta" class="text-[11px] tabular-nums text-slate-400"></span>
                        </div>
                        <div id="img-source-drop"
                             class="mt-2 flex min-h-[12rem] items-center justify-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                            <img id="img-source-preview" alt="原图预览" class="hidden h-auto max-h-[18rem] max-w-full rounded-lg object-contain">
                            <p id="img-source-empty" class="text-xs text-slate-400">点击上方选择，或把图片拖到这里</p>
                        </div>
                    </section>

                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="tool-label mb-0">处理结果</span>
                            <span id="img-output-meta" class="text-[11px] tabular-nums text-slate-400"></span>
                        </div>
                        <div id="img-output-preview"
                             class="mt-2 flex min-h-[12rem] items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <img id="img-output-image" alt="处理结果预览" class="hidden h-auto max-h-[18rem] max-w-full rounded-lg object-contain">
                            <p id="img-output-empty" class="text-xs text-slate-400">处理完成后在这里预览</p>
                        </div>
                        <p id="img-summary" class="tool-hint"></p>
                    </section>
                </div>
            </div>

        </div>

        {{-- 裁剪 / 证件照 / 九宫格：由原「图片裁剪与切图」工具整体合并进来，纯 Canvas 本地处理 --}}
        {{-- hidden 由 photo.js 跟着分类切换：只有裁剪类分类才显示 --}}
        <div data-tool="photo" class="hidden space-y-5">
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
        </div>

        {{-- 转 WebP：原「图片转 WebP」工具整体合并进来，转换在服务端完成 --}}
        <div data-tool="webp" data-panel="webp" data-endpoint="{{ route('api.tools.image') }}" class="hidden space-y-5">
            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_23rem]">
                <div class="space-y-5">
                    <section class="tool-card space-y-4">
                        <div>
                            <label for="wp-file" class="tool-label">选择图片（可多选）</label>
                            <input id="wp-file" type="file" accept="image/*" multiple
                                   class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            <p class="tool-hint">
                                也可以把多张图片一起拖到右侧「待转换」区域，或按 Ctrl/⌘ + V 粘贴。
                                支持 JPG / PNG / WebP / GIF / BMP / AVIF，单张上限约 {{ round(config('image_tools.max_kb') / 1024) }} MB，一次最多 20 张。
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="wp-run" class="tool-btn" disabled>开始转换</button>
                            <button type="button" id="wp-download-all" class="tool-btn-ghost" disabled>全部下载</button>
                            <button type="button" id="wp-reset" class="tool-btn-ghost">重置</button>
                        </div>

                        <p id="wp-status" class="hidden"></p>
                    </section>

                    <section class="tool-card space-y-4">
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div class="sm:col-span-3">
                                <label for="wp-quality" class="tool-label">质量：<span id="wp-quality-label">82</span></label>
                                <input id="wp-quality" type="range" min="20" max="100" step="1" value="82" class="w-full accent-indigo-600">
                            </div>
                            <div>
                                <label for="wp-max-width" class="tool-label">最大宽度（px，可留空）</label>
                                <input id="wp-max-width" type="number" min="16" max="12000" placeholder="例如 1920" class="tool-input">
                            </div>
                            <div>
                                <label for="wp-max-height" class="tool-label">最大高度（px，可留空）</label>
                                <input id="wp-max-height" type="number" min="16" max="12000" placeholder="例如 1080" class="tool-input">
                            </div>
                        </div>

                        <p class="tool-hint">
                            质量越高越清晰、体积越大，80~85 已接近肉眼无损；想更明显地变小可调低质量，或用最大宽高先等比缩小（只缩小不放大）。
                            PNG 的透明通道会保留；动图只取首帧。
                        </p>
                    </section>
                </div>
                <div class="space-y-5">
                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="tool-label mb-0">待转换</span>
                            <span id="wp-queue-meta" class="text-[11px] tabular-nums text-slate-400"></span>
                        </div>
                        <div id="wp-drop" class="mt-2 min-h-32 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3">
                            <ul id="wp-queue" class="space-y-1.5"></ul>
                            <p id="wp-queue-empty" class="py-6 text-center text-xs text-slate-400">点击上方选择，或把多张图片拖到这里</p>
                        </div>
                    </section>

                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="tool-label mb-0">转换结果</span>
                            <span id="wp-summary" class="text-[11px] tabular-nums text-slate-400"></span>
                        </div>
                        <div id="wp-results" class="mt-2 space-y-2"></div>
                        <p id="wp-results-empty" class="py-6 text-center text-xs text-slate-400">转换完成后在这里预览并下载</p>
                    </section>
                </div>
            </div>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">转 WebP 说明</h2>
                <p>· 图片与结果只在本次请求内存活，结果下载后立即删除，不做长期保存。</p>
                <p>· 已经是 WebP 的图片再转一次几乎没有收益；想要更小请优先调低质量或限制最大宽度。</p>
                <p>· 服务器装有 cwebp 时会再自动多压一遍，通常还能再小一些。</p>
                <p>· 单张建议不超过约 {{ round(config('image_tools.max_pixels') / 10000) }} 万像素（手机原图通常在 1200 万像素左右），
                    超出服务器内存预算时会提示先缩小，避免处理过程中途失败。</p>
            </section>
        </div>

        {{-- 转 ICO：原「图片转 ICO」工具整体合并进来，纯浏览器本地生成 --}}
        <div data-tool="ico" data-panel="ico" class="hidden space-y-5">
            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_23rem]">
                <div class="space-y-5">
                    <section id="ico-drop" class="tool-card space-y-3 transition-colors">
                        <div>
                            <label for="ico-file" class="tool-label">选择图片</label>
                            <input id="ico-file" type="file" accept="image/*"
                                   class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                            <p class="tool-hint">
                                支持 JPG / PNG / GIF / WebP / BMP，也可以把图片拖到这里，或按 Ctrl/⌘ + V 粘贴；
                                单张不超过 20 MB，动图只取首帧。
                            </p>
                            <p id="ico-source" class="tool-hint text-slate-500 empty:hidden"></p>
                        </div>
                    </section>

                    <section class="tool-card space-y-4">
                        <div>
                            <span class="tool-label">输出尺寸（可多选）</span>
                            <div id="ico-sizes" class="mt-2 flex flex-wrap gap-2"></div>
                            <p class="tool-hint">
                                常规站点勾 16 / 32 / 48 就够；要照顾高分屏可以加上 64 / 128 / 256，
                                尺寸越多文件越大，但浏览器只会下载需要的那一份。
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_9rem]">
                            <div>
                                <label for="ico-name" class="tool-label">文件名</label>
                                <input id="ico-name" type="text" class="tool-input" value="favicon" maxlength="60"
                                       placeholder="favicon">
                            </div>
                            <div class="flex items-end">
                                <button type="button" id="ico-run" class="tool-btn w-full" disabled>生成图标</button>
                            </div>
                        </div>

                        <p id="ico-status" class="hidden"></p>
                    </section>
                </div>

                <div class="space-y-5">
                    <section class="tool-card">
                        <span class="tool-label mb-0">预览</span>
                        <div id="ico-preview" class="mt-2 flex flex-wrap items-center gap-3"></div>
                        <p id="ico-preview-empty" class="py-8 text-center text-xs text-slate-400">
                            生成后在这里按实际像素预览（棋盘格表示透明）
                        </p>
                    </section>

                    <section class="tool-card">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="tool-label mb-0">下载</span>
                            <span id="ico-meta" class="text-[11px] tabular-nums text-slate-400"></span>
                        </div>
                        <div id="ico-result" class="mt-2"></div>
                        <p id="ico-result-empty" class="py-8 text-center text-xs text-slate-400">还没有生成图标</p>
                    </section>
                </div>
            </div>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">转 ICO 说明</h2>
                <p>· 全程在浏览器本地完成：图片不会上传到服务器，关掉页面就什么都不剩。</p>
                <p>· 非正方形的图片会居中裁成正方形再缩放，不做拉伸变形，避免图标变形。</p>
                <p>· 透明背景默认保留；想要纯色底，可以先用上方「压缩与水印」加底色再转。</p>
                <p>· 多尺寸打包使用 PNG 负载，Windows Vista 及以上的资源管理器、现代浏览器与常见图标工具都能正常读取。</p>
                <p>· 生成的是 favicon.ico；手机桌面图标建议另外导出 180 × 180 的 PNG（apple-touch-icon）。</p>
            </section>
        </div>

        {{-- EXIF 查看：原「EXIF 信息查看器」整体合并进来，本地解析 --}}
        <div data-tool="exif" data-panel="exif" class="hidden grid gap-5 xl:grid-cols-[22rem_minmax(0,1fr)]">
            <section class="tool-card space-y-4">
                <div>
                    <label for="ex-file" class="tool-label">选择图片</label>
                    <input id="ex-file" type="file" accept="image/*"
                           class="w-full cursor-pointer rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-5 text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-white">
                </div>

                <div id="ex-drop" class="ex-drop flex min-h-64 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                    <img id="ex-preview" alt="待解析图片预览" class="hidden max-h-80 max-w-full rounded-lg">
                    <p id="ex-empty" class="py-8 text-center text-xs leading-relaxed text-slate-400">
                        把图片拖到这里<br>或按 Ctrl / ⌘ + V 粘贴截图
                    </p>
                </div>

                <p id="ex-meta" class="text-xs text-slate-400"></p>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="ex-copy" class="tool-btn-ghost" disabled>复制 EXIF JSON</button>
                    <button type="button" id="ex-reset" class="tool-btn-ghost">清空</button>
                </div>

                <p id="ex-status" class="hidden" role="status"></p>

                <p class="tool-hint">微信、微博等平台通常会清除 EXIF；相机直出或未压缩的原图才有完整参数。</p>
            </section>

            <section id="ex-results" class="space-y-5"></section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 服务端处理（压缩、按尺寸裁剪、水印、转 WebP）：上传的图片与处理结果仅用于本次处理，结果文件在下载完成后立即从服务器删除，不做长期保存。</p>
            <p>· 本地处理（自由裁剪、证件照、九宫格）：全部用 Canvas 在浏览器内完成，图片不会离开浏览器，关闭页面后不保留任何文件。</p>
            <p>· 「保持原格式」会沿用原图格式（GIF 动图保持 GIF），转换成 JPEG 时会自动用白色填充透明区域。</p>
            <p>· 压缩率取决于原图：已经压过的图片再压收益有限；想要明显变小可同时调低质量或限制最大宽度。</p>
            <p>· 单张建议不超过约 {{ round(config('image_tools.max_pixels') / 10000) }} 万像素（手机原图通常在 1200 万像素左右）：
                超出服务器内存预算时会提示先缩小，避免处理过程中途失败。</p>
            <p>· 证件照像素按 300 DPI 换算：一寸 295×413、二寸 413×579，具体要求以办理机构为准；九宫格按原图尺寸均分，若原图不是 3 的倍数，最右侧 / 最下方会有 1–2 像素取舍。</p>
            <p>· 浏览器通常不允许一次静默下载多个文件，选择「下载全部」后请允许本站保存多个文件。</p>
        </section>
    </div>
@endsection
