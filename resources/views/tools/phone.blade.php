@extends('layouts.site')

@section('title', '手机号码归属地查询')
@section('description', '在线手机号归属地查询：输入 11 位手机号码，离线查出省 / 市归属地、邮政编码、电话区号与运营商，支持中国广电与虚拟运营商号段。')

@push('vite')
    @vite('resources/js/tools/phone.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">手机号归属地</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">手机号码归属地查询</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            按前 7 位号段查出省、市、邮政编码、电话区号与运营商，号段库随服务端离线读取，不联网、不外发号码。
        </p>
    </header>

    <div class="space-y-5">

        <div data-tool
             data-endpoint="{{ route('api.tools.phone') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="phone-input" class="tool-label mb-0">手机号码</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="beijing" data-sample-target="#phone-input">北京 · 移动</button>
                        <button type="button" class="tool-chip" data-sample="shanghai" data-sample-target="#phone-input">上海 · 联通</button>
                        <button type="button" class="tool-chip" data-sample="jiangsu" data-sample-target="#phone-input">江苏 · 电信</button>
                        <button type="button" class="tool-chip" data-sample="first" data-sample-target="#phone-input">130 号段</button>
                        <button type="button" class="tool-chip" data-sample="broadnet" data-sample-target="#phone-input">中国广电 192</button>
                        <button type="button" class="tool-chip" data-sample="virtual" data-sample-target="#phone-input">虚拟运营商</button>
                        <button type="button" class="tool-chip" data-sample="missing" data-sample-target="#phone-input">未收录号段</button>
                        <button type="button" class="tool-chip" data-clear="#phone-input">清空</button>
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap gap-2">
                    <input id="phone-input" type="text" inputmode="numeric" autocomplete="off" spellcheck="false"
                           maxlength="32" class="tool-input min-w-[16rem] flex-1 font-mono tracking-wider"
                           placeholder="例如 13800138000，支持 +86 前缀与空格、连字符">
                    <button type="button" id="phone-run" class="tool-btn">查询</button>
                </div>

                <p id="phone-status" class="mt-3 hidden"></p>
            </section>

            {{-- 最近查询：记录保存在服务端，只展示本机 IP 自己的记录 --}}
            <section id="phone-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近查询 · 记录保存在服务端</label>
                    <button type="button" id="phone-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="phone-history" class="mt-3 flex flex-wrap gap-2"></div>
                <p class="tool-hint">点击历史项可直接载入当时的查询结果。</p>
            </section>

            <section id="phone-result" class="hidden space-y-5">
                <div class="tool-card">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">归属地</p>
                            <p id="phone-region" class="mt-1.5 break-all text-xl font-semibold text-slate-900">—</p>
                            <p class="mt-1.5 text-sm text-slate-500">
                                <span id="phone-number" class="font-mono"></span>
                                <span class="mx-1.5 text-slate-300">·</span>
                                <span id="phone-prefix" class="font-mono"></span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span id="phone-carrier" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">—</span>
                            <button type="button" class="tool-chip" data-copy="#phone-region">复制归属地</button>
                        </div>
                    </div>

                    <p id="phone-notice" class="mt-4 hidden rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs leading-relaxed text-amber-700"></p>
                </div>

                <div class="grid gap-5 xl:grid-cols-2">
                    <div class="tool-card">
                        <h2 class="tool-label">归属信息</h2>
                        <div id="phone-fields" class="mt-3 space-y-2"></div>
                    </div>

                    <div class="tool-card">
                        <h2 class="tool-label">号码信息</h2>
                        <div id="phone-numbers" class="mt-3 space-y-2"></div>
                    </div>
                </div>

                <div id="phone-notes-card" class="tool-card hidden">
                    <h2 class="tool-label">提示</h2>
                    <ul id="phone-notes" class="mt-3 space-y-1.5 text-sm leading-relaxed text-slate-500"></ul>
                </div>
            </section>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">数据来源与说明</h2>
                <p>
                    · 号段库来自开源项目
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">shitoudev/phone-location</code>
                    （随包分发的 phone.dat，与 lovedboy/phone 同一格式），按前 7 位号段离线匹配，不向第三方发起任何请求。
                </p>
                <p>· 归属地是号码的开户地（发卡地），不等于使用地：号码可以异地使用，前 7 位号段才是归属依据。</p>
                <p>· 2019 年 11 月起已开放携号转网，运营商信息可能与实际不符，请勿用于重要业务判断。</p>
                <p>· 号段库以 7 位号段为粒度，较新的号段可能还没收录，此时会明确提示「未收录」而不是给出错误结果。</p>
            </section>
        </div>
    </div>
@endsection
