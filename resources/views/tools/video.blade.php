@extends('layouts.site')

@section('title', '视频解析')
@section('description', '在线 B 站视频解析工具，输入视频地址即可获取真实播放地址（直链），支持清晰度选择、在线预览、直链复制与下载。')

@push('vite')
    @vite('resources/js/tools/video.js')
@endpush

@php
    use App\Support\ParseWechatContact;

    $hasCookie = filled(config('bilibili.sessdata'));
    $wechatContact = ParseWechatContact::card();
@endphp

@section('content')
    {{-- 视频解析：整屏学习测试水印，标明内容来源与使用边界 --}}
    <x-tool-watermark />

    @include('tools.partials.nav')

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

    <div class="space-y-5">

        <div data-tool
             data-endpoint="{{ route('api.tools.video') }}"
             data-captcha-endpoint="{{ route('api.tools.video.captcha') }}"
             data-records-endpoint="{{ route('api.tools.records') }}"
             data-wechat-contact="{{ e(json_encode($wechatContact, JSON_UNESCAPED_UNICODE)) }}"
             data-wechat-auto-close="{{ (int) config('short_video.wechat_channels.modal_auto_close', 5) }}"
             class="space-y-5">
            {{-- 输入 --}}
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label for="video-url" class="tool-label mb-0">视频地址</label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-sample="链接" data-sample-target="#video-url">链接示例</button>
                        <button type="button" class="tool-chip" data-sample="分享文案" data-sample-target="#video-url">分享文案</button>
                        <button type="button" class="tool-chip" data-sample="bv" data-sample-target="#video-url">BV 号示例</button>
                        <button type="button" class="tool-chip" data-sample="av" data-sample-target="#video-url">av 号示例</button>
                        <button type="button" class="tool-chip" data-clear="#video-url">清空</button>
                    </div>
                </div>

                <input id="video-url" type="text" data-input autocomplete="off" spellcheck="false"
                       class="tool-input mt-2 font-mono text-xs"
                       placeholder="粘贴分享文案或链接，如「【标题】 https://b23.tv/xxxx」，也可直接输入 BV1GJ411x7h7">

                <p class="tool-hint">
                    直接粘贴 App 的分享文案即可，会自动去掉标题只留链接；也支持视频页链接、BV / av 号、番剧链接与 ep / ss 号、b23.tv 短链，带 <code class="rounded bg-slate-100 px-1 py-0.5">&amp;p=2</code> 可指定分 P。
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
                    <button type="button" id="video-run" data-guard-run class="tool-btn">解析地址</button>
                    <button type="button" id="video-reset" class="tool-btn-ghost">重置</button>

                    <span class="ml-auto text-xs {{ $hasCookie ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $hasCookie ? '已配置 SESSDATA，可解析 1080P（DASH）' : '未配置 SESSDATA，最高 720P' }}
                    </span>
                </div>

                <p data-guard-quota class="mt-3 text-xs text-slate-400"></p>
                <p id="video-status" class="mt-3 hidden"></p>
            </section>

            {{-- 人机验证 --}}
            @include('tools.partials.parse-guard')

            {{-- 最近解析 --}}
            <section id="video-history-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="tool-label mb-0">最近解析 · 记录保存在服务端</label>
                    <button type="button" id="video-history-clear" class="tool-chip">清空我的记录</button>
                </div>
                <div id="video-history" class="mt-3 flex flex-wrap gap-2"></div>
                <p class="tool-hint">点击历史项可直接载入当时的解析结果；直链有效期约 2 小时，过期后重新解析即可。</p>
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
                        预览经站内签名代理向 B 站 CDN 取流（带合法 Referer）；若无法播放请重新解析或复制下方直链用下载工具获取。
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
                <p class="pt-1">
                    · 单文件 MP4 / FLV 是 B 站给 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">html5</code>
                    播放器用的通道，目前最高 720P；因此请求 1080P 时页面会自动改用 DASH，
                    拿到的是分离的视频轨与音频轨（附 ffmpeg 合并命令）。
                </p>
                <p>· 解析结果仅供个人学习与研究使用，请勿用于商业用途或二次分发，下载的内容请于 24 小时内删除。</p>
            </section>

            @include('tools.partials.wechat-contact-quick', ['wechatContact' => $wechatContact])

            @include('tools.partials.wechat-contact-modal', [
                'modalId' => 'video-wechat-channels',
                'titleId' => 'video-wechat-title',
            ])
        </div>
    </div>
@endsection
