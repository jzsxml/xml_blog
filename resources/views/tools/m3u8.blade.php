@extends('layouts.site')

@section('title', 'm3u8 视频下载')
@section('description', '粘贴 m3u8 链接即可在线预览、按分片下载并合并成完整视频，服务端代理解决跨域，支持 AES-128 加密流与 fMP4。')

@push('vite')
    @vite('resources/js/tools/m3u8.js')
@endpush

@section('content')
    {{-- m3u8 下载：整屏学习测试水印，标明内容来源与使用边界 --}}
    <x-tool-watermark />

    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">m3u8 下载</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">m3u8 视频下载</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            粘贴 m3u8 播放地址，服务端代取播放列表与分片（绕开浏览器跨域限制），可在线预览、按队列下载并合并为一个完整视频文件。
        </p>
    </header>

    <div class="space-y-5">
        <div data-tool
             data-endpoint="{{ route('api.tools.m3u8.parse') }}"
             class="space-y-5">
            {{-- 输入 --}}
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="m3u8-url" class="tool-label mb-0">m3u8 播放地址</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-clear="#m3u8-url">清空</button>
                    </div>
                </div>

                <input id="m3u8-url" type="text" data-input autocomplete="off" spellcheck="false"
                       class="tool-input mt-2 font-mono text-xs"
                       placeholder="https://example.com/hls/index.m3u8">

                <p class="tool-hint">
                    可以是 master（多清晰度）或媒体播放列表；也可以直接粘贴带 <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">?source=</code> 的地址。
                    加密流目前支持 AES-128，SAMPLE-AES / DRM 无法下载。
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="button" id="m3u8-parse" class="tool-btn">解析</button>
                    <button type="button" id="m3u8-reset" class="tool-btn-ghost">重置</button>
                </div>

                <p id="m3u8-status" class="mt-3 hidden"></p>
            </section>

            {{-- 结果 --}}
            <section id="m3u8-result" class="hidden space-y-5">
                <div class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">解析结果</label>
                        <span id="m3u8-source" class="max-w-full truncate font-mono text-[11px] text-slate-400"></span>
                    </div>

                    <div id="m3u8-badges" class="mt-3 flex flex-wrap gap-1.5"></div>

                    <div id="m3u8-variant-box" class="mt-4 hidden">
                        <label for="m3u8-variant" class="tool-label">清晰度</label>
                        <select id="m3u8-variant" class="tool-select w-full sm:w-80"></select>
                        <p class="tool-hint">切换清晰度会重新解析对应的子播放列表。</p>
                    </div>
                </div>

                <div id="m3u8-preview-card" class="tool-card hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">在线预览</label>
                        <span id="m3u8-preview-label" class="text-xs text-slate-400"></span>
                    </div>

                    <video id="m3u8-player" class="mt-2 max-h-[70vh] w-full rounded-xl bg-slate-900"
                           controls preload="metadata" playsinline></video>

                    <p id="m3u8-preview-error" class="mt-2 hidden rounded-xl bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-700">
                        预览失败：播放列表可能已过期，或平台限制了本站代理。可先尝试下载，或重新解析后再试。
                    </p>

                    <p class="tool-hint">
                        预览由 hls.js 通过本站代理加载播放列表与分片，加密流会顺带请求密钥；代理地址带有效期，失效后重新解析即可。
                    </p>
                </div>

                <div class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">下载</label>
                        <span id="m3u8-size" class="text-xs text-slate-400"></span>
                    </div>

                    <div class="mt-3 grid gap-3 sm:grid-cols-[minmax(0,1fr)_10rem]">
                        <div>
                            <label for="m3u8-name" class="tool-label">文件名</label>
                            <input id="m3u8-name" type="text" class="tool-input" value="video">
                        </div>

                        <div>
                            <label for="m3u8-concurrency" class="tool-label">并发分片</label>
                            <select id="m3u8-concurrency" class="tool-select w-full">
                                <option value="2">2（最稳）</option>
                                <option value="4" selected>4</option>
                                <option value="6">6</option>
                                <option value="8">8（最快）</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="button" id="m3u8-download" class="tool-btn">开始下载并合并</button>
                        <button type="button" id="m3u8-cancel" class="tool-btn-ghost hidden">取消</button>
                        <span id="m3u8-progress-text" class="text-xs text-slate-400"></span>
                    </div>

                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                        <div id="m3u8-progress" class="h-full w-0 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500 transition-all"></div>
                    </div>

                    <p class="tool-hint">
                        下载在浏览器里完成：分片经本站代理取回后合并成 <span id="m3u8-ext">.ts</span> 文件，AES-128 会在本地解密。
                        大文件受浏览器内存限制，超长视频建议分段下载或改用桌面工具。
                    </p>
                </div>
            </section>

            {{-- 空态 --}}
            <section id="m3u8-empty" class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <p class="text-sm text-slate-500">粘贴 m3u8 地址后点击「解析」。</p>
                <p class="mt-1.5 text-xs text-slate-400">解析完成后可在线预览，或直接下载分片并合并为完整视频。</p>
            </section>

            {{-- 说明 --}}
            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">实现说明</h2>
                <p>
                    · 所有请求都经本站代理转发：播放列表会被重写为带签名的本站地址，分片按流转发，因此不受目标站跨域限制。
                </p>
                <p>
                    · 出于安全考虑，代理只访问公网 http / https 地址，内网、回环与保留地址一律拒绝，并限制端口、重定向次数与单次读取大小。
                </p>
                <p>
                    · <strong>合规提示：</strong>本工具仅用于个人学习、研究与自有素材备份，请勿下载或传播未经授权的受版权保护内容。
                </p>
            </section>
        </div>
    </div>
@endsection
