@extends('layouts.site')

@section('title', '天气查询')
@section('description', '在线天气查询：查全国任意城市的实时天气、未来三天预报、24 小时逐小时走势、生活指数、空气质量与天气预警，数据来自和风天气（QWeather）。')

@push('vite')
    @vite('resources/js/tools/weather.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">天气查询</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">天气查询</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            实时天气、未来三天预报、24 小时逐小时走势，附带生活指数、空气质量与天气预警。数据由服务端向和风天气请求并缓存
            {{ $weatherStatus['cache_minutes'] }} 分钟，浏览器不直接访问第三方接口。
        </p>
    </header>

    <div class="space-y-5">

        {{-- data-default-location 是后台配置的默认城市：IP 定位到的城市查不到时，脚本用它再试一次 --}}
        <div data-tool
             data-endpoint="{{ route('api.tools.weather') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             data-default-location="{{ $weatherStatus['default_location'] }}"
             data-configured="{{ $weatherStatus['configured'] && $weatherStatus['host_valid'] ? '1' : '0' }}"
             class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="weather-input" class="tool-label mb-0">城市</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="beijing" data-sample-target="#weather-input">北京</button>
                        <button type="button" class="tool-chip" data-sample="shanghai" data-sample-target="#weather-input">上海</button>
                        <button type="button" class="tool-chip" data-sample="hangzhou" data-sample-target="#weather-input">杭州</button>
                        <button type="button" class="tool-chip" data-sample="shenzhen" data-sample-target="#weather-input">深圳</button>
                        <button type="button" class="tool-chip" data-sample="chengdu" data-sample-target="#weather-input">成都</button>
                        <button type="button" class="tool-chip" data-sample="harbin" data-sample-target="#weather-input">哈尔滨</button>
                        <button type="button" class="tool-chip" data-clear="#weather-input">清空</button>
                    </div>
                </div>

                <div class="mt-2 flex flex-wrap gap-2">
                    <input id="weather-input" type="text" autocomplete="off" spellcheck="false" maxlength="60"
                           value="{{ $weatherStartLocation }}"
                           class="tool-input min-w-[16rem] flex-1"
                           placeholder="城市名称或 LocationID，例如 杭州 / 101210101">
                    {{-- 查询中按钮会切成「查询中…」并带转圈；被限流时切成倒计时 --}}
                    <button type="button" id="weather-run" data-label="查询天气" class="tool-btn inline-flex items-center justify-center gap-2">
                        <span id="weather-run-label">查询天气</span>
                        <span id="weather-run-spinner" class="hidden h-3.5 w-3.5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                    </button>
                </div>

                {{-- 首屏查询的城市来自 IP 归属地定位，说明一下为什么输入框里是它；定位失败时由脚本隐藏 --}}
                @if ($weatherLocated)
                    <p id="weather-located-hint" class="tool-hint">
                        已按你的 IP 归属地定位到「{{ $weatherLocated }}」并自动查询；想查别的城市直接改上面的输入框或点示例按钮。
                    </p>
                @elseif ($weatherForeign)
                    <p class="tool-hint">没能定位到国内城市，输入要查询的城市名后点「查询天气」即可。</p>
                @endif

                <p id="weather-status" class="mt-3 hidden" role="status" aria-live="polite"></p>

                {{-- 剩余查询次数：按 IP 计算，由页面渲染初始值、查询后由接口返回的最新值更新 --}}
                <p id="weather-quota" class="tool-hint">
                    今日剩余 {{ $weatherQuota['day_left'] }} / {{ $weatherQuota['day_limit'] }} 次 · 每分钟上限 {{ $weatherQuota['minute_limit'] }} 次
                </p>

                @unless ($weatherStatus['configured'] && $weatherStatus['host_valid'])
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs leading-relaxed text-amber-700">
                        <p class="font-medium">天气服务还没有配置完成，暂时无法查询。</p>
                        <ul class="mt-1 space-y-1">
                            @unless ($weatherStatus['has_key'])
                                <li>· 缺少 <span class="font-mono">API Key</span>：在和风天气控制台「项目管理」里创建的 Key。</li>
                            @endunless
                            @unless ($weatherStatus['has_host'])
                                <li>· 缺少 <span class="font-mono">API Host</span>：控制台「设置 → API Host」里分配的专属域名，
                                    形如 <span class="font-mono">abcdefg.xy.qweatherapi.com</span>（公共地址对新账号会返回 403 Invalid Host）。</li>
                            @endunless
                            @if ($weatherStatus['has_host'] && ! $weatherStatus['host_valid'])
                                <li>· 当前 API Host「<span class="font-mono">{{ $weatherStatus['host'] }}</span>」不是有效的和风天气域名，需要改成控制台分配的专属域名。</li>
                            @endif
                        </ul>
                        <p class="mt-1">
                            两项都可以在后台「网站配置 → 天气服务」里填写，或者在
                            <code class="rounded bg-amber-100 px-1 py-0.5">.env</code> 里配置
                            <code class="rounded bg-amber-100 px-1 py-0.5">QWEATHER_KEY</code> /
                            <code class="rounded bg-amber-100 px-1 py-0.5">QWEATHER_HOST</code>。
                        </p>
                    </div>
                @endunless
            </section>

            {{-- 最近查询：记录保存在服务端，只展示本机 IP 自己的记录 --}}
            <section id="weather-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近查询 · 记录保存在服务端</label>
                    <button type="button" id="weather-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="weather-history" class="mt-3 flex flex-wrap gap-2"></div>
                <p class="tool-hint">点击历史项可直接载入当时的查询结果。</p>
            </section>

            {{-- 查询中的等待效果：首次查询显示骨架屏；已有结果时在结果上叠一层半透明遮罩，避免内容突然消失又出现 --}}
            <div id="weather-skeleton" class="hidden space-y-5" aria-hidden="true">
                <div class="h-44 animate-pulse rounded-2xl bg-slate-100"></div>
                <div class="grid gap-5 xl:grid-cols-2">
                    <div class="h-36 animate-pulse rounded-2xl bg-slate-100"></div>
                    <div class="h-36 animate-pulse rounded-2xl bg-slate-100"></div>
                </div>
                <div class="h-28 animate-pulse rounded-2xl bg-slate-100"></div>
                <div class="h-32 animate-pulse rounded-2xl bg-slate-100"></div>
            </div>

            <div id="weather-result" class="relative hidden space-y-5">
                {{-- 当前天气 --}}
                <div class="overflow-hidden rounded-2xl bg-gradient-to-br from-sky-500 to-indigo-600 p-5 text-white sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0">
                            <p id="weather-city" class="text-lg font-semibold">—</p>
                            <p id="weather-city-sub" class="mt-0.5 text-xs text-white/70"></p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="weather-warning-badge" class="hidden rounded-full bg-rose-500/90 px-3 py-1 text-xs font-medium"></span>
                            <a id="weather-fx-link" href="#" target="_blank" rel="noopener noreferrer"
                               class="hidden rounded-full bg-white/15 px-3 py-1 text-xs font-medium hover:bg-white/25">和风天气查看</a>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-end gap-4">
                        <div class="flex items-end gap-2">
                            <span id="weather-temp" class="text-5xl font-bold leading-none">--</span>
                            <span class="pb-1 text-2xl font-medium">℃</span>
                        </div>
                        <div class="pb-1">
                            <p id="weather-text" class="text-lg font-medium">—</p>
                            <p id="weather-feels" class="text-xs text-white/70"></p>
                        </div>
                        <div class="ml-auto pb-1 text-right text-xs text-white/70">
                            <p id="weather-updated"></p>
                            <p id="weather-air-summary"></p>
                        </div>
                    </div>

                    <div id="weather-metrics" class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6"></div>
                </div>

                {{-- 预警 --}}
                <section id="weather-warning-card" class="hidden space-y-3">
                    <div id="weather-warnings" class="space-y-2"></div>
                </section>

                {{-- 逐天预报 --}}
                <section class="tool-card">
                    <h2 class="tool-label">未来三天</h2>
                    <div id="weather-daily" class="mt-3 space-y-2"></div>
                </section>

                {{-- 逐小时预报 --}}
                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">24 小时走势</h2>
                        <p class="tool-hint">横向滚动查看全部时段</p>
                    </div>
                    <div id="weather-hourly" class="mt-3 flex gap-2 overflow-x-auto pb-2"></div>
                </section>

                <div class="grid gap-5 xl:grid-cols-2">
                    {{-- 空气质量 --}}
                    <section id="weather-air-card" class="tool-card hidden">
                        <h2 class="tool-label">空气质量</h2>
                        <div id="weather-air" class="mt-3 space-y-2"></div>
                        <div id="weather-air-extra" class="mt-3 grid grid-cols-3 gap-2"></div>
                    </section>

                    {{-- 同名 / 邻近城市切换 --}}
                    <section id="weather-candidates-card" class="tool-card hidden">
                        <h2 class="tool-label">同名的其他城市</h2>
                        <div id="weather-candidates" class="mt-3 flex flex-wrap gap-2"></div>
                        <p class="tool-hint">结果里出现的是最匹配的那一条，如果不对可以直接点上面的城市重新查询。</p>
                    </section>
                </div>

                {{-- 生活指数 --}}
                <section id="weather-indices-card" class="tool-card hidden">
                    <h2 class="tool-label">生活指数</h2>
                    <div id="weather-indices" class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3"></div>
                </section>

                <div id="weather-notes-card" class="tool-card hidden">
                    <h2 class="tool-label">提示</h2>
                    <ul id="weather-notes" class="mt-3 space-y-1.5 text-sm leading-relaxed text-slate-500"></ul>
                </div>

                <div id="weather-loading"
                     class="pointer-events-none absolute inset-0 z-10 flex items-start justify-center rounded-2xl bg-white/70 pt-24 opacity-0 backdrop-blur-[1px] transition-opacity duration-150">
                    <div class="flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-medium text-slate-500 shadow-sm">
                        <span class="h-3.5 w-3.5 animate-spin rounded-full border-2 border-indigo-200 border-t-indigo-500"></span>
                        正在查询天气…
                    </div>
                </div>
            </div>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">数据来源与说明</h2>
                <p>
                    · 查询按 IP 限流：同一 IP 每分钟最多 {{ $weatherQuota['minute_limit'] }} 次、每天最多 {{ $weatherQuota['day_limit'] }} 次；
                    命中缓存的重复查询（{{ $weatherStatus['cache_minutes'] }} 分钟内看同一个城市）不占用每日次数。
                </p>
                <p id="weather-license-info" class="hidden">· <span id="weather-license"></span></p>
                <p>· 天气数据仅供参考，出行决策请以当地气象部门发布的信息为准。</p>
            </section>
        </div>
    </div>
@endsection
