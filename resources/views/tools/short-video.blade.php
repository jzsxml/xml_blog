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
    {{-- 短视频去水印：整屏学习测试水印，标明内容来源与使用边界 --}}
    <x-tool-watermark />

    @include('tools.partials.nav')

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
            小红书图文笔记会额外抓取发布时间、IP 属地、话题标签与互动数据，图片可逐张或打包下载。
        </p>
    </header>

    <div class="space-y-5">

        <div data-tool
             data-endpoint="{{ route('api.tools.short-video') }}"
             data-images-endpoint="{{ route('api.tools.short-video.images') }}"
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
                    <span class="text-slate-500">微信视频号（<code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">weixin.qq.com/sph/</code>）
                    暂不支持自动解析，提交后会提示扫码联系博主微信。</span>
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
            </section>

            {{-- 人机验证 --}}
            @include('tools.partials.parse-guard')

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

                        {{-- 图文笔记的采集信息：发布时间 / IP 属地 / 互动数据 / 话题标签 --}}
                        <p id="sv-stats" class="mt-2.5 text-xs text-slate-400"></p>
                        <div id="sv-tags" class="mt-2 flex flex-wrap gap-1.5"></div>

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

                    <div id="sv-player-error" class="mt-2 hidden rounded-xl border border-amber-200 bg-amber-50 px-3 py-3 text-xs leading-relaxed text-amber-900">
                        <p>预览无法加载（CDN 限制或链接已过期）。请用下方按钮在新窗口打开，或到「素材地址」复制直链另存。</p>
                        <div id="sv-player-fallback" class="mt-2 flex flex-wrap gap-2"></div>
                    </div>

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
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="sv-images-count" class="text-xs text-slate-400"></span>
                            <button type="button" id="sv-images-zip" class="tool-chip hidden">打包下载全部图片</button>
                        </div>
                    </div>
                    <div id="sv-images" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3"></div>
                    <p class="tool-hint">逐张「下载」走本站代理另存为；「打包下载」由服务端抓图后打成一个 zip，直链过期时重新解析即可。</p>
                </div>
            </section>

            {{-- 最近解析（放在结果下方，避免挤占首屏） --}}
            <section id="sv-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">最近解析</h2>
                    <button type="button" id="sv-history-clear" class="tool-chip">清空记录</button>
                </div>
                <p class="mt-1 text-xs text-slate-400">仅保存在本机 IP 对应的服务端记录，点击可回放当时结果。</p>
                <div id="sv-history" class="mt-3 max-h-56 space-y-2 overflow-y-auto"></div>
            </section>

            {{-- 说明 --}}
            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">实现说明</h2>
                <p>
                    · 平台接口随时可能调整，解析失败时请先确认链接是否有效；各平台接口的可用性由上游项目维护。
                </p>
                <p>
                    · 抖音已不再输出分享页数据，本站改为直连 Web 接口并自行生成 <code>a_bogus</code> 签名；
                    字节风控还要求有效的 <code>UIFID</code>，因此需要在 <code>.env</code> 配置
                    <code>SHORT_VIDEO_DOUYIN_COOKIE</code>（登录抖音后把请求头里的 Cookie 整段复制），
                    否则会提示「本站未配置 Cookie」。短链 <code>v.douyin.com/xxx</code> 与长链
                    <code>douyin.com/video/xxx</code> 都可以直接粘贴。
                </p>
                <p>
                    · <strong>合规提示：</strong>解析结果仅用于个人学习、研究与作品备份，素材著作权归原作者与平台所有，
                    请勿用于去除他人作品标识后二次发布或任何商业用途。
                </p>
            </section>

            {{-- 微信视频号：联系博主（弹窗） --}}
            <div id="sv-wechat-channels" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="sv-wechat-title">
                <div data-wechat-backdrop class="absolute inset-0 bg-slate-900/55 backdrop-blur-sm"></div>

                <div class="absolute inset-x-4 top-1/2 mx-auto w-full max-w-sm -translate-y-1/2 rounded-2xl bg-white p-6 shadow-2xl">
                    <div class="flex items-start justify-between gap-3">
                        <h2 id="sv-wechat-title" class="text-base font-semibold text-slate-900" data-wechat-title>扫码添加博主微信</h2>
                        <button type="button" data-wechat-close aria-label="关闭"
                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="h-5 w-5" aria-hidden="true">
                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                        </button>
                    </div>

                    <p class="mt-2 text-sm leading-relaxed text-slate-600" data-wechat-message></p>
                    <p class="mt-2 hidden text-sm font-medium text-emerald-700" data-wechat-id></p>

                    <div class="mt-5 flex flex-col items-center gap-3">
                        <img data-wechat-qr src="" alt="博主微信二维码" width="200" height="200"
                             class="hidden size-[200px] rounded-xl border border-slate-100 bg-slate-50 object-contain shadow-sm">
                        <p class="text-center text-xs leading-relaxed text-slate-500">
                            请使用微信「扫一扫」识别二维码，将视频号分享链接发给博主，人工协助去水印。
                        </p>
                    </div>

                    <button type="button" data-wechat-close class="tool-btn mt-5 w-full">
                        我知道了
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
