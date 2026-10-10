@extends('layouts.site')

@section('title', '网易云 NCM 转 MP3')
@section('description', '把网易云音乐的 NCM 加密缓存还原成 MP3 / FLAC，全部在浏览器本地解密，音频文件不会上传到服务器，支持批量转换。')

@push('vite')
    @vite('resources/js/tools/ncm.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">NCM 转 MP3</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">网易云 NCM 转 MP3</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            还原网易云音乐的加密缓存文件，转回可播放的 MP3 / FLAC，解密全程在浏览器本地完成。
        </p>
    </header>

    <div class="space-y-5">

        <div data-tool class="space-y-5">
            {{-- 选择文件 --}}
            <section class="tool-card">
                <label for="ncm-file" id="ncm-drop"
                       class="flex cursor-pointer flex-col items-center justify-center gap-2.5 rounded-2xl border-2 border-dashed border-slate-300 px-6 py-12 text-center transition hover:border-indigo-400 hover:bg-indigo-50/40">
                    <svg class="h-8 w-8 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                        <polyline points="17 8 12 3 7 8"></polyline>
                        <line x1="12" y1="3" x2="12" y2="15"></line>
                    </svg>
                    <span class="text-sm font-medium text-slate-700">点击选择 .ncm 文件，或拖拽到这里</span>
                    <span class="text-xs text-slate-400">支持一次选择多个文件</span>
                    <input type="file" id="ncm-file" accept=".ncm" multiple class="hidden">
                </label>
            </section>

            {{-- 转换结果 --}}
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="tool-label mb-0">转换结果</h2>
                    <div id="ncm-actions" class="hidden flex-wrap items-center gap-2">
                        <button type="button" id="ncm-download-all" class="tool-btn tool-btn-sm">全部下载</button>
                        <button type="button" id="ncm-clear" class="tool-chip">清空</button>
                    </div>
                </div>

                <p id="ncm-empty"
                   class="mt-4 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-400">
                    还没有转换记录，先选择几个 .ncm 文件吧
                </p>

                <ul id="ncm-list" class="mt-4 space-y-2"></ul>
                <p id="ncm-summary" class="mt-3 text-xs text-slate-400"></p>
            </section>

            {{-- 说明 --}}
            <section class="tool-card">
                <h2 class="tool-label">使用说明</h2>
                <ul class="mt-3 space-y-1.5 text-sm leading-relaxed text-slate-500">
                    <li>· 解密在浏览器本地完成，音频不会上传到服务器，断网也能用。</li>
                    <li>· 缓存文件位置：手机端在网易云音乐设置里可查看缓存目录，电脑端同理；文件名以 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">.ncm</code> 结尾。</li>
                    <li>· 原文件若是无损音质，还原出来的是 FLAC，会按实际格式自动识别并标注。</li>
                    <li>· 转换后的文件名按「歌手 - 歌名」自动命名，可直接保存。</li>
                    <li>· 请仅用于转换自己已购买或已开通会员下载的歌曲，不要用于传播分享。</li>
                </ul>
            </section>
        </div>
    </div>
@endsection
