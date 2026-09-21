@extends('layouts.site')

@section('title', '中文域名转码')
@section('description', '在线中文域名转码：把中文域名（IDN）转换为 Punycode 标准编码（xn-- 前缀），纯前端计算，粘贴中文域名或整条链接即可得到 ASCII 域名。')

@push('vite')
    @vite('resources/js/tools/punycode.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">中文域名转码</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">中文域名转码</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            把中文字符串转换成 Punycode 标准编码，例如 <span class="font-mono text-xs">中文.中国</span> →
            <span class="font-mono text-xs">xn--fiq228c.xn--fiqs8s</span>。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="puny-input" class="tool-label mb-0">中文域名 / 链接</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="简体" data-sample-target="#puny-input">简体示例</button>
                        <button type="button" class="tool-chip" data-sample="繁体" data-sample-target="#puny-input">繁体示例</button>
                        <button type="button" class="tool-chip" data-sample="链接" data-sample-target="#puny-input">整条链接</button>
                        <button type="button" class="tool-chip" data-clear="#puny-input">清空</button>
                    </div>
                </div>

                <input id="puny-input" type="text" autocomplete="off" spellcheck="false"
                       class="tool-input mt-2 font-mono text-xs"
                       placeholder="例如：中文.中国，或 https://中文域名.中国/路径?q=1">

                <p class="tool-hint">
                    支持中文句号「。」当作分隔符；粘贴整条链接时只转码主机名，路径与查询参数原样保留。
                    输入为空时不会报错，转换在浏览器本地完成，不会上传任何数据。
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="button" id="puny-run" class="tool-btn">转码</button>
                    <button type="button" id="puny-reset" class="tool-btn-ghost">重置</button>
                </div>

                <p id="puny-status" class="mt-3 hidden"></p>
            </section>

            {{-- 空态 --}}
            <section id="puny-empty"
                     class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <p class="text-sm text-slate-500">输入中文域名后会自动转码，也可以点击「转码」。</p>
                <p class="mt-1.5 text-xs text-slate-400">结果包含逐段（标签）对照表与可复制的 Punycode 域名。</p>
            </section>

            {{-- 结果 --}}
            <section id="puny-result" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">Punycode 域名</label>
                        <button type="button" id="puny-copy" class="tool-chip">复制域名</button>
                    </div>

                    <pre id="puny-output" data-output class="tool-output mt-2 break-all" style="min-height: 3.5rem"></pre>

                    <p class="tool-hint">
                        原始域名：<code id="puny-original" class="break-all font-mono text-[11px]"></code>
                    </p>

                    <div id="puny-full-wrap" class="mt-3 hidden">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <label class="tool-label mb-0">完整链接（主机名已转码）</label>
                            <button type="button" class="tool-chip" data-copy="#puny-full">复制链接</button>
                        </div>
                        <pre id="puny-full" data-output class="tool-output mt-2 break-all" style="min-height: 3.5rem"></pre>
                    </div>
                </section>

                <section class="tool-card">
                    <label class="tool-label mb-0">逐段对照</label>
                    <div id="puny-rows" class="mt-3 space-y-2"></div>
                </section>
            </section>

            {{-- 说明 --}}
            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>
                    · 中文域名（IDN）在 DNS、证书与部分程序里必须先转换成 ASCII 的 Punycode 形式（<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">xn--</code> 前缀），
                    本工具按 <strong>RFC 3492</strong> 算法逐段编码，结果与浏览器地址栏、IDNA 的 ToASCII 一致。
                </p>
                <p>· 域名按「.」分段处理：每段单独编码，已经是 ASCII 的段（如 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">com</code>、<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">xn--</code> 开头）保持原样。</p>
                <p>· 单个标签转码后不能超过 63 个字符，整个域名不能超过 253 个字符；超出时会给出提示。</p>
                <p>· 实现位于 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">resources/js/tools/lib/punycode-utils.js</code>，全部在浏览器本地计算。</p>
            </section>
        </div>
    </div>
@endsection
