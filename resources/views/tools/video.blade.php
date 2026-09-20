@extends('layouts.site')

@section('title', '视频解析')
@section('description', '在线 B 站视频解析工具，输入视频地址即可获取真实播放地址（直链），支持清晰度选择、在线预览、直链复制与下载。')

@push('vite')
    @vite('resources/js/tools/video.js')
@endpush

@php
    $hasCookie = filled(config('bilibili.sessdata'));
@endphp

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">视频解析</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">B 站视频解析</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            粘贴 B 站视频地址，服务端调用 bilibili-parse 解析出真实播放地址，可直接预览、复制直链或下载。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool
             data-endpoint="{{ route('api.tools.video') }}"
             data-captcha-endpoint="{{ route('api.tools.video.captcha') }}"
             class="space-y-5">
            {{-- 输入 --}}
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="video-url" class="tool-label mb-0">视频地址</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="链接" data-sample-target="#video-url">链接示例</button>
                        <button type="button" class="tool-chip" data-sample="bv" data-sample-target="#video-url">BV 号示例</button>
                        <button type="button" class="tool-chip" data-sample="av" data-sample-target="#video-url">av 号示例</button>
                        <button type="button" class="tool-chip" data-clear="#video-url">清空</button>
                    </div>
                </div>

                <input id="video-url" type="text" data-input autocomplete="off" spellcheck="false"
                       class="tool-input mt-2 font-mono text-xs"
                       placeholder="https://www.bilibili.com/video/BV1GJ411x7h7 或直接输入 BV1GJ411x7h7">

                <p class="tool-hint">
                    支持视频页链接、BV / av 号、番剧链接与 ep / ss 号、b23.tv 短链；带 <code class="rounded bg-slate-100 px-1 py-0.5">&amp;p=2</code> 可指定分 P。
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="video-quality" class="tool-label">期望清晰度</label>
                        <select id="video-quality" class="tool-select w-full">
                            @foreach (\App\Services\BilibiliVideoService::qualityOptions() as $option)
                                <option value="{{ $option['value'] }}" @selected($option['value'] === 80)>{{ $option['label'] }}</option>
                            @endforeach
                        </select>
                        <p class="tool-hint">1080P 需要登录凭证；1080P 高码率与 4K 需要大会员。</p>
                    </div>

                    <div>
                        <label for="video-format" class="tool-label">输出格式</label>
                        <select id="video-format" class="tool-select w-full">
                            @foreach (\App\Services\BilibiliVideoService::FORMATS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="tool-hint">单文件 MP4 / FLV 通道最高 720P；请求更高清晰度会自动改用 DASH。</p>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <button type="button" id="video-run" class="tool-btn">解析地址</button>
                    <button type="button" id="video-reset" class="tool-btn-ghost">重置</button>

                    <span class="ml-auto text-xs {{ $hasCookie ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $hasCookie ? '已配置 SESSDATA，可解析 1080P（DASH）' : '未配置 SESSDATA，最高 720P' }}
                    </span>
                </div>

                <p id="video-quota" class="mt-3 text-xs text-slate-400"></p>
                <p id="video-status" class="mt-3 hidden"></p>
            </section>

            {{-- 人机验证 --}}
            <section id="video-captcha-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="video-captcha-input" class="tool-label mb-0">安全验证</label>
                    <span id="video-captcha-note" class="text-xs text-slate-400"></span>
                </div>

                <div class="mt-3 flex flex-wrap items-start gap-3">
                    <button type="button" id="video-captcha-image" title="点击刷新验证码"
                            class="grid h-[60px] w-[168px] shrink-0 place-items-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-400"></button>

                    <div class="min-w-[12rem] flex-1">
                        <input id="video-captcha-input" type="text" autocomplete="off" spellcheck="false" maxlength="8"
                               class="tool-input font-mono uppercase tracking-[0.3em]"
                               placeholder="输入图中字符（不区分大小写）">
                        <p id="video-captcha-hint" class="tool-hint">
                            点击左侧图片可刷新验证码；通过验证后 {{ round(config('bilibili.limits.verified_ttl') / 60) }} 分钟内免验证，
                            但仍受次数限制。
                        </p>
                    </div>
                </div>
            </section>

            {{-- 最近解析 --}}
            <section id="video-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近解析</label>
                    <button type="button" id="video-history-clear" class="tool-chip">清空记录</button>
                </div>
                <div id="video-history" class="mt-3 flex flex-wrap gap-2"></div>
            </section>

            {{-- 空态 --}}
            <section id="video-empty"
                     class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                <p class="text-sm text-slate-500">粘贴 B 站地址后点击「解析地址」，就能拿到真实播放地址。</p>
                <p class="mt-1.5 text-xs text-slate-400">解析结果包含封面、标题、UP 主、清晰度与实际直链，并支持在线预览。</p>
            </section>

            {{-- 结果 --}}
            <section id="video-result" class="hidden space-y-5">
                <div class="tool-card grid gap-5 sm:grid-cols-[13rem_minmax(0,1fr)]">
                    <img id="video-cover" src="" alt="视频封面" referrerpolicy="no-referrer"
                         class="aspect-video w-full rounded-xl bg-slate-100 object-cover">

                    <div class="min-w-0">
                        <h2 id="video-title" class="text-lg font-semibold leading-snug text-slate-900"></h2>
                        <p id="video-part" class="mt-1 text-sm text-slate-500"></p>

                        <div id="video-badges" class="mt-3 flex flex-wrap gap-1.5"></div>

                        <p id="video-meta" class="mt-3 text-xs text-slate-400"></p>

                        <a id="video-web" href="#" target="_blank" rel="noreferrer noopener"
                           class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">
                            在 B 站打开原页面 ↗
                        </a>
                    </div>
                </div>

                <div id="video-player-card" class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">在线预览</label>
                        <span id="video-player-label" class="text-xs text-slate-400"></span>
                    </div>

                    <video id="video-player" class="mt-2 aspect-video w-full rounded-xl bg-slate-900"
                           controls preload="metadata" playsinline referrerpolicy="no-referrer"></video>

                    <p class="tool-hint">
                        预览直接读取 B 站 CDN 直链（已关闭 Referer 头）；若长时间无法播放，说明该地址有额外限制，
                        可改用下方「新窗口打开」或复制直链后用下载工具获取。
                        DASH 格式下预览的是视频轨（没有声音），音频在下方的音频轨地址中单独提供。
                    </p>
                </div>

                <div class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">真实地址</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" id="video-copy" class="tool-chip">复制主地址</button>
                            <a id="video-open" href="#" target="_blank" rel="noreferrer noopener" class="tool-chip">新窗口打开</a>
                            <button type="button" id="video-copy-all" class="tool-chip">复制全部</button>
                        </div>
                    </div>

                    <div id="video-links" class="mt-3 space-y-2"></div>
                    <p id="video-note" class="tool-hint"></p>
                </div>
            </section>

            {{-- 说明 --}}
            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">实现说明</h2>
                <p>
                    · 前端 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">resources/js/tools/video.js</code>
                    负责收集参数并调用
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">POST {{ route('api.tools.video') }}</code>。
                </p>
                <p>
                    · 服务端由
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">VideoController</code> 与
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">BilibiliVideoService</code>
                    实现，解析内核为开源项目
                    <a href="https://github.com/injahow/bilibili-parse" target="_blank" rel="noreferrer noopener"
                       class="font-medium text-indigo-600 hover:underline">bilibili-parse</a>
                    （MIT），源码内置在 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">app/Support/Bilibili/Bilibili.php</code>。
                </p>
                <p>
                    · 直链有效期约 2 小时，服务端缓存 10 分钟；过期后重新解析即可。
                    高清晰度需要在 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">.env</code>
                    中配置 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">BILIBILI_SESSDATA</code>（浏览器 Cookie 中的 SESSDATA 值），
                    修改后若执行过 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">config:cache</code> 需运行
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">php artisan config:clear</code>。
                </p>

                <div class="overflow-x-auto">
                    <table class="mt-3 w-full min-w-[36rem] text-left text-xs">
                        <thead class="text-slate-400">
                            <tr>
                                <th class="pb-2 pr-4 font-medium">清晰度</th>
                                <th class="pb-2 pr-4 font-medium">需要的身份</th>
                                <th class="pb-2 font-medium">可用的输出格式</th>
                            </tr>
                        </thead>
                        <tbody class="text-slate-500">
                            <tr class="border-t border-slate-100">
                                <td class="py-2 pr-4">360P / 480P / 720P</td>
                                <td class="py-2 pr-4">游客即可</td>
                                <td class="py-2">MP4 / FLV 单文件、DASH</td>
                            </tr>
                            <tr class="border-t border-slate-100">
                                <td class="py-2 pr-4">1080P 高清</td>
                                <td class="py-2 pr-4">登录（配置 SESSDATA）</td>
                                <td class="py-2">仅 DASH（自动切换）</td>
                            </tr>
                            <tr class="border-t border-slate-100">
                                <td class="py-2 pr-4">1080P 60 帧 / 高码率 / 4K / HDR</td>
                                <td class="py-2 pr-4">大会员，且视频本身支持</td>
                                <td class="py-2">仅 DASH</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p class="pt-1">
                    · 单文件 MP4 / FLV 是 B 站给 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">html5</code>
                    播放器用的通道，目前最高 720P；因此请求 1080P 时页面会自动改用 DASH，
                    拿到的是分离的视频轨与音频轨（附 ffmpeg 合并命令）。
                </p>

                <h2 class="pt-2 text-base font-semibold text-slate-900">人机验证与限流</h2>
                <p>
                    · 解析接口会消耗服务器与 B 站的资源，因此按 IP 做了限制：
                    前 <strong>{{ config('bilibili.limits.free_attempts') }}</strong> 次解析免验证码，
                    超过后必须填写图中的验证码，通过验证后
                    {{ round(config('bilibili.limits.verified_ttl') / 60) }} 分钟内免验证（次数限制依然生效）。
                </p>
                <p>
                    · 次数限制：每分钟最多 {{ config('bilibili.limits.per_minute') }} 次请求、
                    每天最多 {{ config('bilibili.limits.per_day') }} 次解析、
                    每天最多 {{ config('bilibili.limits.per_day_requests') }} 次请求，
                    且两次请求至少间隔 {{ config('bilibili.limits.cooldown') }} 秒；超出会返回 429 并提示等待时间。
                </p>
                <p>
                    · 验证码为服务端生成的 SVG 图片，答案只保存在服务端缓存中（不随接口下发），
                    有效期 {{ round(config('bilibili.limits.captcha_ttl') / 60) }} 分钟、
                    连续答错 {{ config('bilibili.limits.captcha_tries') }} 次自动作废，属一次性凭证。
                    所有阈值都可在 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">config/bilibili.php</code>
                    的 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">limits</code> 中调整。
                </p>
                <p>· 解析结果仅供个人学习与研究使用，请勿用于商业用途或二次分发，下载的内容请于 24 小时内删除。</p>
            </section>
        </div>
    </div>
@endsection
