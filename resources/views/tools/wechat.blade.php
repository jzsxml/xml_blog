@extends('layouts.site')

@section('title', '公众号文章转 Word')
@section('description', '粘贴微信公众号文章链接或分享文案，自动提取标题、作者与正文，下载正文图片并嵌入，一键下载可编辑的 Word 文档（.docx）。')

@push('vite')
    @vite('resources/js/tools/wechat.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">公众号文章转 Word</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">公众号文章转 Word</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            粘贴文章链接或整段分享文案，服务端抽取正文、下载图片，生成可编辑的 .docx；文件随下载发送完毕后立即从服务器删除。
        </p>
    </header>

    <div class="space-y-5">
        <div data-tool data-endpoint="{{ route('api.tools.wechat-article') }}" class="space-y-5">
            <section class="tool-card space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="wechat-url" class="tool-label mb-0">文章链接</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-wechat-sample>填入示例</button>
                        <button type="button" id="wechat-clear" class="tool-chip">清空</button>
                    </div>
                </div>

                <textarea id="wechat-url" rows="3" spellcheck="false" autocomplete="off"
                          class="tool-input w-full resize-y font-mono text-xs leading-relaxed"
                          placeholder="https://mp.weixin.qq.com/s/xxxxxxxx&#10;也可以直接粘贴 App 的分享文案，会自动取出链接"></textarea>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="wechat-run" class="tool-btn">转换成 Word</button>
                    <span class="text-xs text-slate-400">一般 2–10 秒，正文图片越多越慢</span>
                </div>

                <p id="wechat-status" class="hidden text-sm" role="status"></p>

                <p class="tool-hint">
                    只接受 <code class="rounded bg-slate-100 px-1 py-0.5">mp.weixin.qq.com/s/</code> 开头的公众号文章；视频、小程序卡片、评论区不会写进文档。
                </p>
            </section>

            {{-- 结果 --}}
            <section data-wechat-result
                     class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-emerald-700">已生成 Word 文档</p>
                        <p data-wechat-filename class="mt-1 truncate text-sm font-semibold text-slate-800"></p>
                        <p data-wechat-summary class="mt-1 text-xs text-slate-500"></p>
                    </div>
                    <button type="button" data-wechat-download class="tool-btn shrink-0">重新下载</button>
                </div>
            </section>

            {{-- 说明 --}}
            <section class="tool-card">
                <h2 class="text-base font-semibold text-slate-900">转换说明</h2>

                <div class="mt-3 grid gap-4 text-sm text-slate-600 sm:grid-cols-2">
                    <div>
                        <p class="font-medium text-slate-700">会保留</p>
                        <ul class="mt-1.5 space-y-1 text-xs leading-relaxed text-slate-500">
                            <li>标题、作者、发布时间与原文链接</li>
                            <li>段落、加粗、字号与文字颜色</li>
                            <li>正文图片（自动下载并等比缩放，内嵌到文档）</li>
                            <li>表格与有序 / 无序列表</li>
                        </ul>
                    </div>
                    <div>
                        <p class="font-medium text-slate-700">不保留</p>
                        <ul class="mt-1.5 space-y-1 text-xs leading-relaxed text-slate-500">
                            <li>视频、音频、小程序卡片等互动组件</li>
                            <li>花哨的排版效果（浮动、背景图、动画）</li>
                            <li>评论区、推荐位、公众号二维码</li>
                            <li>需要在页面里点击后才显示的内容</li>
                        </ul>
                    </div>
                </div>

                <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-500">
                    文档按原样抓取，仅供个人阅读与存档使用；转载、再分发前请取得作者授权，并注明原文出处。
                </p>
            </section>
        </div>
    </div>
@endsection
