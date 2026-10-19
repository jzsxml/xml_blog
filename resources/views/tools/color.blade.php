@extends('layouts.site')

@section('title', '颜色选择与配色工具')
@section('description', '在线颜色选择器与配色工具：HEX、RGB、HSL 互转，一键生成单色、类似色、互补色、三角配色，预览并复制 CSS 渐变代码。')

@push('vite')
    @vite('resources/js/tools/color.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">颜色与配色</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">颜色选择与配色</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            选一个主色，查看 HEX / RGB / HSL，生成常用配色方案，并直接改成可复制的 CSS 渐变。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-[21rem_minmax(0,1fr)]">
            <section class="tool-card space-y-4">
                <div>
                    <label for="cl-main" class="tool-label">主颜色</label>
                    <input id="cl-main" type="color" value="#6366f1"
                           class="h-16 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                </div>

                <div>
                    <label for="cl-hex" class="tool-label">HEX</label>
                    <input id="cl-hex" type="text" value="#6366f1" maxlength="7" spellcheck="false"
                           class="tool-input font-mono uppercase">
                    <p class="tool-hint">支持 3 位或 6 位十六进制，例如 <code class="rounded bg-slate-100 px-1">#f60</code>。</p>
                </div>

                <div class="grid grid-cols-1 gap-2 text-xs">
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                        <span class="text-slate-400">RGB</span>
                        <span id="cl-rgb" class="font-mono text-slate-600">rgb(99, 102, 241)</span>
                    </div>
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                        <span class="text-slate-400">HSL</span>
                        <span id="cl-hsl" class="font-mono text-slate-600">hsl(239, 84%, 67%)</span>
                    </div>
                </div>

                <div>
                    <label for="cl-mode" class="tool-label">配色方案</label>
                    <select id="cl-mode" class="tool-input">
                        <option value="mono">单色渐变</option>
                        <option value="analogous" selected>类似色</option>
                        <option value="complementary">互补色</option>
                        <option value="triadic">三角配色</option>
                        <option value="split">分裂互补</option>
                        <option value="tetradic">四方配色</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="cl-generate" class="tool-btn">生成配色</button>
                    <button type="button" id="cl-random" class="tool-btn-ghost">随机颜色</button>
                </div>
            </section>

            <section class="tool-card space-y-5">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">配色结果</h2>
                        <span class="text-xs text-slate-400">点击色块复制 HEX</span>
                    </div>
                    <div id="cl-palette" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5"></div>
                </div>

                <div>
                    <h2 class="text-base font-semibold text-slate-900">CSS 渐变</h2>
                    <div id="cl-gradient" class="mt-3 h-32 rounded-xl border border-slate-200 sm:h-40"></div>

                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <div>
                            <label for="cl-start" class="tool-label">起始色</label>
                            <input id="cl-start" type="color" value="#6366f1"
                                   class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                        </div>
                        <div>
                            <label for="cl-end" class="tool-label">结束色</label>
                            <input id="cl-end" type="color" value="#22d3ee"
                                   class="h-11 w-full cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="cl-angle" class="tool-label">角度：<span id="cl-angle-label">135°</span></label>
                        <input id="cl-angle" type="range" min="0" max="360" step="15" value="135"
                               class="w-full accent-indigo-600">
                    </div>

                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <code id="cl-code" class="block break-all font-mono text-xs text-slate-600">background: linear-gradient(135deg, #6366f1, #22d3ee);</code>
                        <div class="mt-2 flex justify-end">
                            <button type="button" id="cl-copy" class="tool-chip tool-btn-sm">复制 CSS</button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 「类似色」在主色两侧偏移色相，适合做柔和的界面配色；「互补色」对比强，适合强调按钮或图表。</p>
            <p>· 所有色块都可以点击复制 HEX；渐变代码使用标准 CSS <code class="rounded bg-slate-100 px-1">linear-gradient</code>，可直接粘贴到样式表。</p>
            <p>· 颜色换算与配色生成都在浏览器本地完成，不会上传你选择的颜色。</p>
        </section>
    </div>
@endsection
