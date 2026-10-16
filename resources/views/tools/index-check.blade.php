@extends('layouts.site')

@section('title', '网站收录查询')
@section('description', '在线查询域名的收录量：一次拿到百度、必应、搜狗、360 搜索四家给出的收录页数，附人工核对入口，并说明各家的统计口径与限制。')

@push('vite')
    @vite('resources/js/tools/index-check.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">网站收录查询</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">网站收录查询</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            输入域名，一次拿到百度、必应、搜狗、360 搜索四家的收录量。数字是各家结果页给出的估算值，
            取不到的会如实说明原因并给出人工核对入口，不会给出假数据。
        </p>
    </header>

    <div class="space-y-5">

        <div data-tool
             data-endpoint="{{ route('api.tools.index-check') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             data-site-domain="{{ $siteIndexStatus['site_domain'] }}"
             class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="index-check-input" class="tool-label mb-0">域名</label>
                    <div class="flex flex-wrap gap-2">
                        @if ($siteIndexStatus['site_domain'] !== '')
                            <button type="button" class="tool-chip" data-sample="self" data-sample-target="#index-check-input">本站域名</button>
                        @endif
                        <button type="button" class="tool-chip" data-sample="qq" data-sample-target="#index-check-input">qq.com</button>
                        <button type="button" class="tool-chip" data-sample="cnblogs" data-sample-target="#index-check-input">cnblogs.com</button>
                        <button type="button" class="tool-chip" data-sample="baidu" data-sample-target="#index-check-input">baidu.com</button>
                        <button type="button" class="tool-chip" data-clear="#index-check-input">清空</button>
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap gap-2">
                    <input id="index-check-input" type="text" autocomplete="off" spellcheck="false"
                           maxlength="{{ $siteIndexStatus['max_length'] }}"
                           class="tool-input min-w-[16rem] flex-1 font-mono"
                           placeholder="域名或整条网址，例如 example.com / https://www.example.com/page">
                    <button type="button" id="index-check-run" class="tool-btn">查询收录</button>
                </div>

                <label class="mt-3 flex items-center gap-2 text-xs text-slate-500">
                    <input id="index-check-force" type="checkbox"
                           class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    跳过缓存（默认 {{ $siteIndexStatus['cache_minutes'] }} 分钟内复用上一次的抓取结果）
                </label>

                <p id="index-check-status" class="mt-3 hidden" role="status" aria-live="polite"></p>

                @unless ($siteIndexStatus['enabled'])
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs leading-relaxed text-amber-700">
                        <p class="font-medium">网站收录查询暂时关闭了，现在查询会直接返回「暂不可用」。</p>
                        <p class="mt-1">
                            站长可以在 <code class="rounded bg-amber-100 px-1 py-0.5">.env</code> 里把
                            <code class="rounded bg-amber-100 px-1 py-0.5">TOOL_SITE_INDEX_ENABLED</code> 设为 <span class="font-mono">true</span> 重新打开。
                        </p>
                    </div>
                @endunless
            </section>

            {{-- 最近查询：记录保存在服务端，只展示本机 IP 自己的记录 --}}
            <section id="index-check-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近查询 · 记录保存在服务端</label>
                    <button type="button" id="index-check-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="index-check-history" class="mt-3 flex flex-wrap gap-2"></div>
                <p class="tool-hint">点击历史项可直接载入当时的查询结果。</p>
            </section>

            <section id="index-check-result" class="hidden space-y-5">
                <div class="tool-card">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">查询域名</p>
                            <p id="index-check-domain" class="mt-1.5 break-all font-mono text-xl font-semibold text-slate-900">—</p>
                            <p id="index-check-meta" class="mt-1.5 text-xs text-slate-500"></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span id="index-check-total" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">—</span>
                            <button type="button" class="tool-chip" data-copy="#index-check-copy">复制结果</button>
                        </div>
                    </div>

                    {{-- 复制结果的文本来源，页面不直接展示 --}}
                    <span id="index-check-copy" data-output class="hidden"></span>
                </div>

                <div id="index-check-engines" class="grid gap-5 xl:grid-cols-2"></div>

                <div id="index-check-notes-card" class="tool-card hidden">
                    <h2 class="tool-label">提示</h2>
                    <ul id="index-check-notes" class="mt-3 space-y-1.5 text-sm leading-relaxed text-slate-500"></ul>
                </div>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">数据来源与说明</h2>
                <p>
                    · 收录量来自
                    @foreach ($siteIndexStatus['engines'] as $engine)
                        {{ $engine['name'] }}@if (! $loop->last)、@endif
                    @endforeach
                    四家搜索结果页：服务端带上浏览器标识实时抓取「<span class="font-mono">site:域名</span>」的结果页，
                    再解析页面上的收录量文案，不使用任何第三方接口。
                </p>
                <p>
                    · 取不到就如实说明：百度对服务端 IP 常有安全验证，其它几家偶尔也会限流。这类结果会标成「需人工确认」或
                    「没给出数字」，并且每张卡片都带一个「去查看」链接，可以在自己的浏览器里打开同一句查询人工确认。
                </p>
                <p>
                    · 必应还有第三种情况：它的国内版会把服务端的 site: 查询降级成其它关键词的结果（列出来的全是别的域名）。
                    这时它给出的数量与你的域名完全无关，本站会标成「未取到（引擎降级）」，而不是把这个数字当成收录量报出来；
                    等几分钟再查一次，或者在浏览器里切到「国际版」，通常就能看到真正的数字。
                </p>
                <p>
                    · 各家的统计口径不同（是否含子域名、是否去重、是否只统计已建索引的页面都不一样），所以数字只能横向参考，
                    不能相加，也不适合作为精确数据——百度也会在自己的结果页标注「数字为估算值」。
                </p>
                <p>
                    · 同一域名、同一搜索引擎 {{ $siteIndexStatus['cache_minutes'] }} 分钟内复用上一次的抓取结果，勾选「跳过缓存」可强制重抓；
                    单次查询超时 {{ $siteIndexStatus['timeout'] }} 秒，四家并发发出，通常几秒内返回。为了不被搜索引擎判定为刷量，接口限流为 10 次/分钟。
                </p>
                <p>
                    · 本站不做任何验证绕过。如果自己的站点在百度站长平台做过验证，那里的索引量比这里精确得多。
                </p>
            </section>
        </div>
    </div>
@endsection
