@extends('layouts.site')

@section('title', '网页源代码查看 / 模拟爬虫访问')
@section('description', '在线查看任意网页的 HTML 源码、标题与结构统计，并可用百度蜘蛛、Googlebot、Bingbot 等 User-Agent 与自定义请求头模拟爬虫访问，查看状态码、重定向链、响应头与耗时。')

@inject('webFetch', 'App\Services\WebFetchService')

@php
    $presets = $webFetch->presets();
@endphp

@push('vite')
    @vite('resources/js/tools/web-fetch.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">网络工具</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">网页源代码查看 / 模拟爬虫访问</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            由服务端代访目标网址，查看源码与结构统计，或切换爬虫 User-Agent、自定义请求头模拟搜索引擎抓取。
            出于安全考虑，内网与保留地址不可访问，单次最多读取 {{ round(config('tool_fetch.max_bytes') / 1024) }} KB。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool
             data-endpoint="{{ route('api.tools.web-fetch') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="source">网页源代码</button>
                <button type="button" class="tool-tab" data-tab="crawler">模拟爬虫访问</button>
            </div>

            {{-- 网页源代码：最简输入，用普通浏览器 UA 抓取 --}}
            <div data-panel="source" class="space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="wf-source-url" class="tool-label mb-0">网页地址</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="example" data-sample-target="#wf-source-url">example.com</button>
                            <button type="button" class="tool-chip" data-sample="json" data-sample-target="#wf-source-url">JSON 接口</button>
                            <button type="button" class="tool-chip" data-sample="robots" data-sample-target="#wf-source-url">robots.txt</button>
                        </div>
                    </div>

                    <div class="mt-2 flex flex-wrap gap-2">
                        <input id="wf-source-url" type="text"
                               class="tool-input min-w-[16rem] flex-1 font-mono"
                               placeholder="例如 https://example.com/page.html（不写协议默认 https）">
                        <button type="button" id="wf-source-run" class="tool-btn">查看源码</button>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2">
                            <input id="wf-source-follow" type="checkbox" checked class="rounded border-slate-300">
                            跟随跳转（最多 {{ config('tool_fetch.max_redirects') }} 次）
                        </label>
                        <label class="flex items-center gap-2">超时
                            <select id="wf-source-timeout" class="tool-select">
                                <option value="10">10 秒</option>
                                <option value="15" selected>15 秒</option>
                                <option value="30">30 秒</option>
                            </select>
                        </label>
                    </div>

                    <div id="wf-source-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 模拟爬虫：可自定义 UA、请求头、方法与超时 --}}
            <div data-panel="crawler" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="wf-crawl-url" class="tool-label mb-0">目标网址</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-sample="example" data-sample-target="#wf-crawl-url">example.com</button>
                            <button type="button" class="tool-chip" data-sample="robots" data-sample-target="#wf-crawl-url">robots.txt</button>
                        </div>
                    </div>

                    <div class="mt-2 flex flex-wrap gap-2">
                        <input id="wf-crawl-url" type="text"
                               class="tool-input min-w-[16rem] flex-1 font-mono"
                               placeholder="例如 https://example.com/sitemap.xml">
                        <button type="button" id="wf-crawl-run" class="tool-btn">模拟访问</button>
                    </div>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="wf-method" class="tool-label">请求方法</label>
                            <select id="wf-method" class="tool-select w-full">
                                <option value="GET">GET 获取内容</option>
                                <option value="HEAD">HEAD 只看响应头</option>
                            </select>
                        </div>
                        <div>
                            <label for="wf-preset" class="tool-label">User-Agent 预设</label>
                            <select id="wf-preset" class="tool-select w-full">
                                @foreach ($presets as $preset)
                                    <option value="{{ $preset['key'] }}" data-user-agent="{{ $preset['user_agent'] }}">{{ $preset['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="wf-timeout" class="tool-label">超时</label>
                            <select id="wf-timeout" class="tool-select w-full">
                                <option value="10">10 秒</option>
                                <option value="15" selected>15 秒</option>
                                <option value="30">30 秒</option>
                            </select>
                        </div>
                        <div class="flex items-end pb-1">
                            <label class="flex items-center gap-2 text-sm text-slate-600">
                                <input id="wf-follow" type="checkbox" checked class="rounded border-slate-300">
                                跟随跳转
                            </label>
                        </div>
                    </div>

                    <div class="mt-3">
                        <label for="wf-ua" class="tool-label">自定义 User-Agent（留空则用上面的预设）</label>
                        <input id="wf-ua" class="tool-input font-mono" placeholder="MyBot/1.0 (+https://example.com/bot)">
                    </div>

                    <div class="mt-3">
                        <label for="wf-headers" class="tool-label">自定义请求头（每行一个「名称: 值」）</label>
                        <textarea id="wf-headers" class="tool-area" style="min-height: 6rem"
                                  placeholder="Referer: https://www.baidu.com/&#10;Accept-Language: zh-CN,zh;q=0.9&#10;Cookie: session=abc123"></textarea>
                        <p class="tool-hint">
                            Host、Content-Length 等连接级请求头会被忽略；常见用法：模拟 Referer 来源、带上 Cookie 查看登录后页面。
                        </p>
                    </div>

                    <div id="wf-crawl-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 结果（两个标签页共用） --}}
            <section id="wf-result" class="hidden space-y-5">
                <div class="tool-card">
                    <div class="flex flex-wrap items-center gap-3">
                        <span id="wf-status-badge" class="rounded-full px-3 py-1 text-xs font-medium">—</span>
                        <span id="wf-status-text" class="text-sm text-slate-600"></span>
                        <span id="wf-elapsed" class="text-xs text-slate-400"></span>
                    </div>

                    <p id="wf-final-url" class="mt-2 break-all font-mono text-xs text-slate-500"></p>

                    <div id="wf-notices" class="mt-3 space-y-2"></div>

                    <div id="wf-meta" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4"></div>
                </div>

                <div id="wf-stats-card" class="tool-card hidden">
                    <h2 class="tool-label">源码结构统计</h2>
                    <div id="wf-stats" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6"></div>
                </div>

                <div id="wf-redirect-card" class="tool-card hidden">
                    <h2 class="tool-label">跳转链路</h2>
                    <div id="wf-redirects" class="mt-3 space-y-1.5"></div>
                </div>

                <div class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">响应正文</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#wf-source">复制源码</button>
                            <button type="button" id="wf-download" class="tool-chip">下载文件</button>
                            <button type="button" id="wf-open" class="tool-chip">新窗口打开</button>
                        </div>
                    </div>
                    <p id="wf-source-info" class="tool-hint"></p>
                    <pre id="wf-source" data-output class="tool-output mt-2" style="min-height: 12rem; max-height: 32rem"></pre>
                    <p class="tool-hint">
                        只想美化格式？把源码贴到
                        <a href="{{ route('tools.format') }}" class="text-indigo-600 underline">代码格式化与 HTML 工具</a>
                        里即可缩进整理。
                    </p>
                </div>

                <div class="tool-card">
                    <h2 class="tool-label">请求与响应头</h2>
                    <div class="mt-3 grid gap-4 lg:grid-cols-2">
                        <div>
                            <p class="text-xs font-medium text-slate-500">实际发出的请求头</p>
                            <div id="wf-request-headers" class="mt-2 max-h-72 overflow-auto"></div>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-slate-500">目标站点返回的响应头</p>
                            <div id="wf-response-headers" class="mt-2 max-h-72 overflow-auto"></div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 最近抓取：记录保存在服务端，只展示本机 IP 自己的记录 --}}
            <section id="wf-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近抓取 · 记录保存在服务端</label>
                    <button type="button" id="wf-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="wf-history" class="mt-3 space-y-2"></div>
                <p class="tool-hint">点击记录可把当时的地址与参数填回表单，重新抓取一次（源码不落库）。</p>
            </section>
        </div>
    </div>
@endsection
