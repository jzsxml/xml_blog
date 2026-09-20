@extends('layouts.site')

@section('title', 'IP 地址查询')
@section('description', '在线 IP 归属地查询：返回国家、地区、城市与运营商，并支持地址类型判断、格式换算与 IPv4 网段计算。')

@push('vite')
    @vite('resources/js/tools/ip.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">IP 查询</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">IP 地址查询</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            查询 IP 的国家、地区、城市与运营商，并给出地址类型、格式换算与网段信息，数据来自服务端离线库。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool
             data-endpoint="{{ route('api.tools.ip') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="ip-input" class="tool-label mb-0">IP 地址</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="dns" data-sample-target="#ip-input">114.114.114.114</button>
                        <button type="button" class="tool-chip" data-sample="google" data-sample-target="#ip-input">8.8.8.8</button>
                        <button type="button" class="tool-chip" data-sample="cloudflare" data-sample-target="#ip-input">1.1.1.1</button>
                        <button type="button" class="tool-chip" data-sample="private" data-sample-target="#ip-input">192.168.1.1</button>
                        <button type="button" class="tool-chip" data-sample="cidr" data-sample-target="#ip-input">192.168.1.10/24</button>
                        <button type="button" class="tool-chip" data-sample="v6" data-sample-target="#ip-input">2001:db8::1</button>
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap gap-2">
                    <input id="ip-input" type="text"
                           class="tool-input min-w-[14rem] flex-1 font-mono"
                           placeholder="例如 8.8.8.8、192.168.1.0/24，留空则查询当前访问者 IP">
                    <button type="button" id="ip-run" class="tool-btn">查询</button>
                    <button type="button" id="ip-self" class="tool-btn-ghost">查询我的 IP</button>
                </div>

                <p id="ip-status" class="mt-3 hidden"></p>
            </section>

            {{-- 最近查询：记录保存在服务端，只展示本机 IP 自己的记录 --}}
            <section id="ip-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近查询 · 记录保存在服务端</label>
                    <button type="button" id="ip-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="ip-history" class="mt-3 flex flex-wrap gap-2"></div>
                <p class="tool-hint">点击历史项可直接载入当时的查询结果。</p>
            </section>

            <section id="ip-result" class="hidden space-y-5">
                <div class="tool-card">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">归属地</p>
                            <p id="ip-location" class="mt-1.5 break-all text-xl font-semibold text-slate-900">—</p>
                            <p class="mt-1.5 text-sm text-slate-500">
                                <span id="ip-address" class="font-mono"></span>
                                <span class="mx-1.5 text-slate-300">·</span>
                                <span id="ip-version"></span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span id="ip-scope" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">—</span>
                            <button type="button" class="tool-chip" data-copy="#ip-location">复制归属地</button>
                        </div>
                    </div>

                    <p id="ip-notice" class="mt-4 hidden rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs leading-relaxed text-amber-700"></p>
                </div>

                <div class="grid gap-5 xl:grid-cols-2">
                    <div class="tool-card">
                        <h2 class="tool-label">地区信息</h2>
                        <div id="ip-fields" class="mt-3 space-y-2"></div>
                    </div>

                    <div class="tool-card">
                        <h2 class="tool-label">格式换算</h2>
                        <div id="ip-format" class="mt-3 space-y-2"></div>
                    </div>
                </div>

                <div id="ip-network-card" class="tool-card hidden">
                    <h2 class="tool-label">网段信息（IPv4）</h2>
                    <div id="ip-network" class="mt-3 space-y-2"></div>
                </div>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">数据来源与接口说明</h2>
                <p>
                    · 归属地取自项目内置的离线 <strong>ip2region</strong> 数据库，不调用第三方接口、无需联网；
                    IPv4 可精确到省市区与运营商，国外 IP 一般只能到国家 / 地区级。
                </p>
                <p>
                    · IPv6 归属地需要额外下载约 36MB 数据文件（<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">php vendor/bin/ip2down download v6</code>），
                    未安装时仍可返回地址类型与格式换算。
                </p>
                <p>
                    · 输入框支持 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">IP/前缀</code> 形式（如 192.168.1.10/24），
                    会额外给出网络地址、子网掩码、广播地址、地址范围与可用主机数。
                </p>
                <p>
                    · 服务端接口 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">POST {{ route('api.tools.ip') }}</code>
                    请求体 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{ ip }</code>，留空则查询请求方 IP；
                    接口限流 60 次/分钟。查询记录（含返回结果）会保存到本站数据库，
                    可在下方「最近查询」载入，或执行 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">DELETE {{ route('api.tools.records') }}</code> 清空自己的记录。
                </p>
            </section>
        </div>
    </div>
@endsection
