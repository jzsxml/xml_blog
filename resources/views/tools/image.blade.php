@extends('layouts.site')

@section('title', '图片处理')
@section('description', '在线压缩优化图片、裁剪尺寸并添加文字或图片水印，处理在服务端完成，结果可直接下载。')

@push('vite')
    @vite('resources/js/tools/image.js')
@endpush

@section('content')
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
            压缩优化、裁剪与水印可自由组合；处理结果只在服务器临时目录停留一次下载的时间，下载后立即删除。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool data-endpoint="{{ route('api.tools.image') }}" class="space-y-5">
            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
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

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 上传的图片与处理结果仅用于本次处理，结果文件在下载完成后立即从服务器删除，不做长期保存。</p>
                <p>· 「保持原格式」会沿用原图格式（GIF 动图保持 GIF），转换成 JPEG 时会自动用白色填充透明区域。</p>
                <p>· 压缩率取决于原图：已经压过的图片再压收益有限；想要明显变小可同时调低质量或限制最大宽度。</p>
                <p>· 单张建议不超过约 {{ round(config('image_tools.max_pixels') / 10000) }} 万像素（手机原图通常在 1200 万像素左右）：
                    超出服务器内存预算时会提示先缩小，避免处理过程中途失败。</p>
                <p>· 接口为 <code class="rounded bg-white px-1.5 py-0.5 text-xs">POST /api/tools/image</code>，限流 60 次/分钟，可被其他应用复用。</p>
            </section>
        </div>
    </div>
@endsection
