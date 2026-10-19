@extends('layouts.site')

@section('title', '图片转 ICO 图标')
@section('description', '在线把 JPG / PNG / GIF / WebP 转成 favicon.ico，可同时打包 16 / 32 / 48 / 64 / 128 / 256 多种尺寸，保留透明通道，全部在浏览器本地完成。')

@push('vite')
    @vite('resources/js/tools/favicon.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">图片转 ICO</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">图片转 ICO 图标</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            选一张图片，直接生成可直接使用的 favicon.ico；一个文件里同时装下多种尺寸，浏览器与系统会各取所需。
        </p>
    </header>

    <div data-tool class="space-y-5">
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
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 全程在浏览器本地完成：图片不会上传到服务器，关掉页面就什么都不剩。</p>
            <p>· 非正方形的图片会居中裁成正方形再缩放，不做拉伸变形，避免图标变形。</p>
            <p>· 透明背景默认保留；想要纯色底，可以先用「图片处理」加底色再转。</p>
            <p>· 多尺寸打包使用 PNG 负载，Windows Vista 及以上的资源管理器、现代浏览器与常见图标工具都能正常读取。</p>
            <p>· 生成的是 favicon.ico；手机桌面图标建议另外导出 180 × 180 的 PNG（apple-touch-icon）。</p>
        </section>
    </div>
@endsection
