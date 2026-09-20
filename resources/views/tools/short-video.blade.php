@extends('layouts.site')

@section('title', '短视频去水印')
@section('description', '抖音 / 快手 / 小红书 / 微博 / 今日头条 / 皮皮虾 短视频去水印解析，粘贴分享链接即可获取无水印视频、封面、作者与背景音乐信息。')

@push('vite')
    @vite('resources/js/tools/short-video.js')
@endpush

@php
    use App\Services\ShortVideoService;

    $platforms = ShortVideoService::supportedPlatforms();
    $cookieKeys = array_keys(array_filter(
        ShortVideoService::PLATFORMS,
        fn (array $item): bool => (bool) ($item['cookie'] ?? false),
    ));
    $cookieStatus = app(ShortVideoService::class)->cookieStatus();
@endphp

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">短视频去水印</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">短视频去水印解析</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            粘贴短视频分享链接，服务端解析出无水印视频直链、封面、作者与背景音乐；支持图集与实况图。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool
             data-endpoint="{{ route('api.tools.short-video') }}"
             data-captcha-endpoint="{{ route('api.tools.video.captcha') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             class="space-y-5">
            {{-- 输入 --}}
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="sv-url" class="tool-label mb-0">分享链接</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="抖音" data-sample-target="#sv-url">抖音示例格式</button>
                        <button type="button" class="tool-chip" data-sample="小红书" data-sample-target="#sv-url">小红书示例格式</button>
                        <button type="button" class="tool-chip" data-clear="#sv-url">清空</button>
                    </div>
                </div>

                <input id="sv-url" type="text" data-input autocomplete="off" spellcheck="false"
                       class="tool-input mt-2 font-mono text-xs"
                       placeholder="粘贴分享链接，例如 https://v.douyin.com/xxxxxx/ 或「复制链接」得到的一整段文字">

                <p class="tool-hint">
                    请粘贴 App 里「分享 → 复制链接」得到的原始链接，示例按钮只演示格式，需替换成真实链接。
                    <span class="text-amber-600">小红书必须是带 <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">xsec_token</code>
                    的分享链接，浏览器地址栏的 <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">/explore/xxx</code> 直链解析不出内容。</span>
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="sv-platform" class="tool-label">平台</label>
                        <select id="sv-platform" class="tool-select w-full">
                            <option value="">自动识别</option>
                            @foreach ($platforms as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="tool-hint">识别失败时可手动指定平台。</p>
                    </div>

                    <div>
                        <label class="tool-label">支持情况</label>
                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @foreach ($platforms as $key => $label)
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-medium {{ in_array($key, $cookieKeys, true) ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $label }}{{ in_array($key, $cookieKeys, true) ? ' · 需 Cookie' : '' }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="button" id="sv-run" data-guard-run class="tool-btn">解析去水印</button>
                    <button type="button" id="sv-reset" class="tool-btn-ghost">重置</button>
                </div>

                <p data-guard-quota class="mt-3 text-xs text-slate-400"></p>
                <p id="sv-status" class="mt-3 hidden"></p>
            </section>

            {{-- Cookie 自检 --}}
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">Cookie 状态（服务端自检）</label>
                    <span class="text-xs text-slate-400">只显示是否命中登录态字段，不显示 Cookie 内容</span>
                </div>

                <div class="mt-3 space-y-2">
                    @foreach ($cookieStatus as $key => $status)
                        <div class="flex flex-wrap items-start gap-2 rounded-xl bg-slate-50 px-3 py-2">
                            <span class="shrink-0 text-xs font-medium text-slate-600">{{ $status['label'] }}</span>
                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $status['login'] ? 'bg-emerald-50 text-emerald-700' : ($status['configured'] ? 'bg-amber-50 text-amber-700' : 'bg-slate-200 text-slate-600') }}">
                                {{ $status['login'] ? '已登录' : ($status['configured'] ? '已配置但未登录' : '未配置') }}
                            </span>
                            <span class="min-w-0 flex-1 text-[11px] leading-relaxed text-slate-500">{{ $status['hint'] }}</span>
                        </div>
                    @endforeach
                </div>

                <p class="tool-hint">
                    抖音、快手多数作品免登录也能解析，登录态 Cookie 主要用于降低风控概率；小红书必须使用带
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">xsec_token</code> 的分享链接。
                    配置方法：浏览器登录对应网站 → F12 →
                    任意请求的「请求头 → cookie」整段复制 → 写入
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">.env</code> 的
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">SHORT_VIDEO_DOUYIN_COOKIE</code> /
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">SHORT_VIDEO_KUAISHOU_COOKIE</code> /
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">SHORT_VIDEO_XIAOHONGSHU_COOKIE</code>，
                    然后执行
                    <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">php artisan optimize:clear</code>。
                </p>
            </section>

            {{-- 人机验证 --}}
            @include('tools.partials.parse-guard')

            {{-- 最近解析 --}}
            <section id="sv-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近解析 · 记录保存在服务端</label>
                    <button type="button" id="sv-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="sv-history" class="mt-3 flex flex-wrap gap-2"></div>
                <p class="tool-hint">点击历史项可直接载入当时的解析结果；平台直链存在时效，失效后重新解析即可。</p>
            </section>

            {{-- 空态 --}}
            <section id="sv-empty" class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <p class="text-sm text-slate-500">粘贴分享链接后点击「解析去水印」即可。</p>
                <p class="mt-1.5 text-xs text-slate-400">解析结果包含无水印视频直链、封面、作者、背景音乐，图集与实况图同样支持。</p>
            </section>

            {{-- 结果 --}}
            <section id="sv-result" class="hidden space-y-5">
                <div class="tool-card grid gap-5 sm:grid-cols-[13rem_minmax(0,1fr)]">
                    <img id="sv-cover" src="" alt="封面" referrerpolicy="no-referrer"
                         class="aspect-[3/4] w-full rounded-xl bg-slate-100 object-cover">

                    <div class="min-w-0">
                        <h2 id="sv-title" class="text-lg font-semibold leading-snug text-slate-900"></h2>
                        <p id="sv-desc" class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-500"></p>

                        <div id="sv-badges" class="mt-3 flex flex-wrap gap-1.5"></div>

                        <div id="sv-author" class="mt-4 flex items-center gap-2.5"></div>

                        <a id="sv-source" href="#" target="_blank" rel="noreferrer noopener"
                           class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">
                            查看原始链接 ↗
                        </a>
                    </div>
                </div>

                <div id="sv-player-card" class="tool-card hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">无水印预览</label>
                        <span id="sv-player-label" class="text-xs text-slate-400"></span>
                    </div>

                    <video id="sv-player" class="mt-2 max-h-[70vh] w-full rounded-xl bg-slate-900"
                           controls preload="metadata" playsinline referrerpolicy="no-referrer"></video>

                    <p id="sv-player-error" class="mt-2 hidden rounded-xl bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-700">
                        浏览器无法直接播放该地址（平台 CDN 会拒绝带第三方 Referer 的请求，或直链已过期）。
                        可复制下方「素材地址」里的直链，用「打开」在新窗口播放后右键另存，或交给下载工具。
                    </p>

                    <p class="tool-hint">
                        预览经本站代理转发（服务端以不带 Referer 的请求取流），因此能绕过平台 CDN 的
                        Referer 限制；直链通常有时间限制，失效后重新解析即可。
                        需要保存视频时可用下方「新窗口打开」再右键另存，或复制直链交给下载工具。
                    </p>
                </div>

                <div class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">素材地址</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="sv-copy" class="tool-chip">复制主地址</button>
                            <button type="button" id="sv-copy-all" class="tool-chip">复制全部</button>
                        </div>
                    </div>

                    <div id="sv-links" class="mt-3 space-y-2"></div>
                    <p id="sv-note" class="tool-hint"></p>
                </div>

                <div id="sv-images-card" class="tool-card hidden">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">图集 / 实况图</label>
                        <span id="sv-images-count" class="text-xs text-slate-400"></span>
                    </div>
                    <div id="sv-images" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3"></div>
                </div>
            </section>

            {{-- 说明 --}}
            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">实现说明</h2>
                <p>
                    · 前端 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">resources/js/tools/short-video.js</code>
                    调用
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">POST {{ route('api.tools.short-video') }}</code>，
                    限流与人机验证与 B 站解析共用同一套配额。
                </p>
                <p>
                    · 服务端由
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">ShortVideoController</code> 与
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">ShortVideoService</code>
                    实现，各平台解析代码内置在
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">app/Support/ShortVideo/Upstream</code>，
                    来自开源项目
                    <a href="https://github.com/jiuhunwl/short_videos" target="_blank" rel="noreferrer noopener"
                       class="font-medium text-indigo-600 hover:underline">jiuhunwl/short_videos</a>（MIT，作者 JH-Ahua）。
                </p>
                <p>
                    · 抖音、快手、小红书对未登录请求经常返回风控或空数据，建议在
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">.env</code> 中配置
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">SHORT_VIDEO_DOUYIN_COOKIE</code>、
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">SHORT_VIDEO_KUAISHOU_COOKIE</code>、
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">SHORT_VIDEO_XIAOHONGSHU_COOKIE</code>
                    （登录后从浏览器开发者工具复制完整 Cookie）。只填设备标识（如抖音的
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">fg_uid</code>）不算登录态，接口仍按游客处理；
                    顶部「Cookie 状态」可查看是否命中登录态字段。抖音解析失败时会自动改用免 Cookie 的网页版兜底，
                    兜底同样拿不到内容时会直接报错，不再返回空结果。
                </p>
                <p>
                    · 微博的解析脚本内置了一份固定的 Cookie，时间久了容易失效，表现为「标题、封面正常但取不到视频直链」，
                    此时可复制原始链接到微博 App / 网页端保存；上游接口恢复后无需改动本站。
                </p>
                <p>
                    · 若上游返回的是带作者代理域名的地址，本站会自动还原成平台原始地址，并把代理地址留作备用，
                    不会让下载流量默认经过第三方服务器。
                </p>
                <p>
                    · 页面预览走
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">GET {{ route('api.tools.short-video.stream') }}</code>
                    同源代理（带签名与 6 小时有效期，只放行各平台 CDN 域名）。原因是平台 CDN 会校验 Referer，
                    浏览器直接播放解析出的直链常被返回 403；代理由服务端以不带 Referer 的请求取流，
                    并透传 Range 以支持拖动进度条，代理不可用时前端会自动退回直链再试一次。
                </p>
                <p>
                    · 平台接口随时可能调整，解析失败时请先确认链接是否有效；各平台接口的可用性由上游项目维护。
                </p>
                <p>
                    · <strong>合规提示：</strong>解析结果仅用于个人学习、研究与作品备份，素材著作权归原作者与平台所有，
                    请勿用于去除他人作品标识后二次发布或任何商业用途。
                </p>
            </section>
        </div>
    </div>
@endsection
