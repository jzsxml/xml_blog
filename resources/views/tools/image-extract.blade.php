@extends('layouts.site')

@section('title', '网页图片批量提取')
@section('description', '在线提取网页中的图片地址：输入网址即可批量收集 img、srcset、og:image 与背景图，支持预览、复制地址和打开原图。')

@push('vite')
    @vite('resources/js/tools/image-extract.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">网页图片提取</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">网页图片批量提取</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            输入网页地址，由服务器代访并解析页面，批量找出图片链接。支持普通图片、srcset、社交卡片图和内联背景图。
        </p>
    </header>

    <div data-tool data-endpoint="{{ route('api.tools.web-fetch') }}" class="space-y-5">
        <section class="tool-card space-y-4">
            <div class="flex flex-col gap-2 sm:flex-row">
                <input id="ie-url" type="url" inputmode="url" placeholder="https://example.com/page"
                       autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <div class="flex shrink-0 gap-2">
                    <button type="button" id="ie-fetch" class="tool-btn flex-1 sm:flex-none">提取图片</button>
                    <button type="button" id="ie-clear" class="tool-btn-ghost">清空</button>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-600">
                <label class="flex min-h-9 cursor-pointer items-center gap-2">
                    <input id="ie-format-only" type="checkbox" class="h-4 w-4 accent-indigo-600">
                    只保留常见图片扩展名
                </label>
                <label class="flex min-h-9 cursor-pointer items-center gap-2">
                    <input id="ie-backgrounds" type="checkbox" class="h-4 w-4 accent-indigo-600">
                    包含内联背景图
                </label>
                <span class="text-xs text-slate-400">单次最多展示 300 张，每 20 秒最多请求 20 次</span>
            </div>

            <p id="ie-status" class="hidden" role="status"></p>
        </section>

        <section class="tool-card">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">提取结果</h2>
                    <p id="ie-summary" class="mt-1 text-xs text-slate-400"></p>
                </div>
                <div class="flex flex-1 flex-wrap items-center justify-end gap-2 sm:flex-none">
                    <input id="ie-filter" type="search" placeholder="按地址筛选…" autocomplete="off"
                           class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-600 outline-none transition focus:border-indigo-300 focus:ring-2 focus:ring-indigo-100 sm:w-48">
                    <button type="button" id="ie-copy-all" class="tool-chip justify-center" disabled>复制全部地址</button>
                </div>
            </div>

            <div id="ie-empty" class="mt-4 rounded-xl border border-dashed border-slate-300 px-4 py-14 text-center text-xs leading-relaxed text-slate-400">
                输入网页地址并点「提取图片」<br>结果会以缩略图网格展示
            </div>

            <div id="ie-grid" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-4 xl:grid-cols-5"></div>
        </section>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 抓取由本站服务器完成（目标网页可能有防盗链或反爬限制），并禁用了内网、回环与保留地址，避免被用来探测内部网络。</p>
            <p>· 只解析 HTML 中的图片地址，不会下载图片正文；缩略图由你的浏览器直接向原站请求，原站可能限制外链显示。</p>
            <p>· 图片版权归原网站或作者所有，提取地址仅用于学习、素材整理等合法用途，请勿批量转载受版权保护的内容。</p>
            <p>· 懒加载页面可能只返回占位图，可在真实浏览器中滚动后再复制源码，或用「包含内联背景图」补充提取。</p>
        </section>
    </div>
@endsection
