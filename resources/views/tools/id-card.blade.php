@extends('layouts.site')

@section('title', '身份证归属地解析')
@section('description', '在线身份证归属地解析：输入 18 位（或 15 位）身份证号，离线解析省市区归属地、性别、出生日期与周岁，并校验号码校验位是否正确。')

@push('vite')
    @vite('resources/js/tools/id-card.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">身份证解析</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">身份证归属地解析</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            按前 6 位行政区划代码解析省、市、区县，同时给出性别、出生日期与周岁，并校验号码是否有效。
            全部在服务端离线计算，不联网查询。
        </p>
    </header>

    <div class="space-y-5">

        <div data-tool
             data-endpoint="{{ route('api.tools.id-card') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="id-card-input" class="tool-label mb-0">身份证号码</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="beijing" data-sample-target="#id-card-input">北京 · 东城区</button>
                        <button type="button" class="tool-chip" data-sample="hefei" data-sample-target="#id-card-input">合肥 · 瑶海区</button>
                        <button type="button" class="tool-chip" data-sample="shenzhen" data-sample-target="#id-card-input">深圳 · 南山区</button>
                        <button type="button" class="tool-chip" data-sample="revoked" data-sample-target="#id-card-input">已撤销区划</button>
                        <button type="button" class="tool-chip" data-sample="direct" data-sample-target="#id-card-input">省直辖县级市</button>
                        <button type="button" class="tool-chip" data-sample="legacy" data-sample-target="#id-card-input">15 位旧号码</button>
                        <button type="button" class="tool-chip" data-sample="invalid" data-sample-target="#id-card-input">校验位错误</button>
                        <button type="button" class="tool-chip" data-clear="#id-card-input">清空</button>
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap gap-2">
                    <input id="id-card-input" type="text" inputmode="numeric" autocomplete="off" spellcheck="false"
                           maxlength="32" class="tool-input min-w-[16rem] flex-1 font-mono tracking-wider"
                           placeholder="粘贴身份证号码，支持带空格 / 连字符">
                    <button type="button" id="id-card-run" class="tool-btn">解析</button>
                </div>

                <p id="id-card-status" class="mt-3 hidden"></p>
            </section>

            {{-- 最近查询：记录保存在服务端，只展示本机 IP 自己的记录，且只保存脱敏号码 --}}
            <section id="id-card-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近查询 · 记录保存在服务端</label>
                    <button type="button" id="id-card-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="id-card-history" class="mt-3 flex flex-wrap gap-2"></div>
                <p class="tool-hint">点击历史项可直接载入当时的解析结果；记录里的号码已脱敏。</p>
            </section>

            <section id="id-card-result" class="hidden space-y-5">
                <div class="tool-card">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">归属地</p>
                            <p id="id-card-region" class="mt-1.5 break-all text-xl font-semibold text-slate-900">—</p>
                            <p class="mt-1.5 text-sm text-slate-500">
                                <span id="id-card-masked" class="font-mono"></span>
                                <span class="mx-1.5 text-slate-300">·</span>
                                <span id="id-card-code" class="font-mono"></span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span id="id-card-valid" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">—</span>
                            <span id="id-card-region-status" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">—</span>
                            <button type="button" class="tool-chip" data-copy="#id-card-region">复制归属地</button>
                        </div>
                    </div>
                </div>

                <div class="grid gap-5 xl:grid-cols-2">
                    <div class="tool-card">
                        <h2 class="tool-label">基本信息</h2>
                        <div id="id-card-fields" class="mt-3 space-y-2"></div>
                    </div>

                    <div class="tool-card">
                        <h2 class="tool-label">校验信息</h2>
                        <div id="id-card-checks" class="mt-3 space-y-2"></div>
                    </div>
                </div>

                <div id="id-card-changed-card" class="tool-card hidden">
                    <h2 class="tool-label">区划变更去向</h2>
                    <div id="id-card-changed" class="mt-3 flex flex-wrap gap-2"></div>
                    <p class="tool-hint">该代码已撤销或变更，下面是民政部门给出的承接区划。</p>
                </div>

                <div id="id-card-notes-card" class="tool-card hidden">
                    <h2 class="tool-label">提示</h2>
                    <ul id="id-card-notes" class="mt-3 space-y-1.5 text-sm leading-relaxed text-slate-500"></ul>
                </div>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">数据来源与隐私说明</h2>
                <p>
                    · 区划数据来自开源包
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">hejunjie/china-division</code>
                    （随包分发的全国省市区数据，含历史区划与变更记录），解析在服务端离线完成，不向第三方发起任何请求。
                </p>
                <p>· 号码只在内存中参与计算：接口返回、使用记录里都是脱敏后的形式（前 6 位 + 后 4 位），不会把完整号码写入数据库。</p>
                <p>· 前 6 位是户口所在县（区）的行政区划代码，代表户籍归属，不等于出生地，也不代表现居住地。</p>
                <p>· 解析结果仅供开发调试与信息核对使用，不能作为身份核验依据。</p>
            </section>
        </div>
    </div>
@endsection
