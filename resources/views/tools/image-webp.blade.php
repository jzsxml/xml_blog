@extends('layouts.site')

@section('title', '图片转 WebP')
@section('description', '批量把 JPG / PNG / GIF / BMP / AVIF 转成 WebP，实时对比体积，支持逐张下载或一次性全部下载。')

@push('vite')
    @vite('resources/js/tools/image-webp.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">图片转 WebP</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">图片转 WebP</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            WebP 相比 JPEG 通常小 25%~35%、相比 PNG 小 60%~90%，是网页图片的首选格式。选择或拖入多张图片，逐张转换后可直接下载。
        </p>
    </header>

    <div data-tool data-endpoint="{{ route('api.tools.image') }}" class="space-y-5">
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
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 处理在服务器完成：图片与结果只在本次请求内存活，结果下载后立即删除，不做长期保存。</p>
            <p>· 已经是 WebP 的图片再转一次几乎没有收益；想要更小请优先调低质量或限制最大宽度。</p>
            <p>· 服务器装有 cwebp 时会再自动多压一遍，通常还能再小一些。</p>
            <p>· 单张建议不超过约 {{ round(config('image_tools.max_pixels') / 10000) }} 万像素（手机原图通常在 1200 万像素左右），
                超出服务器内存预算时会提示先缩小，避免处理过程中途失败。</p>
        </section>
    </div>
@endsection
