@extends('layouts.site')

@section('title', '音乐搜索 - 多平台搜歌与试听')
@section('description', '一次搜索同时查询酷狗音乐、QQ 音乐与网易云音乐，按歌手或歌名找歌，免费曲目可在页面内直接试听；搜索与地址解析由本站自建的音乐服务完成，不经过第三方接口。')

@inject('music', 'App\Services\MusicService')

@php
    $platforms = $music->platforms();
    $enabled = $music->isEnabled();
    // 只在启用时才去问服务状态；页面渲染多一次「服务没起来」的探测没必要重复做，服务端已加短缓存
    $online = $enabled && $music->isOnline();
@endphp

@push('vite')
    @vite('resources/js/tools/music.js')
@endpush

@section('content')
    {{-- 跨平台搜索：整屏学习测试水印，标明内容来源与使用边界 --}}
    <x-tool-watermark />

    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">音乐搜索</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">音乐搜索</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            一次搜索同时查 {{ count($platforms) }} 个平台，按歌名、歌手或专辑找歌；免费曲目可以在页面里直接试听。
        </p>
    </header>

    <div class="space-y-5">

        <div id="music-tool"
             data-tool
             data-endpoint="{{ route('api.tools.music.search') }}"
             data-play-endpoint="{{ route('api.tools.music.play') }}"
             data-enabled="{{ $enabled ? '1' : '0' }}"
             class="space-y-5">

            @if (! $enabled)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-700">
                    音乐搜索当前已关闭（<code class="rounded bg-amber-100 px-1.5 py-0.5 text-xs">TOOL_MUSIC_ENABLED=false</code>），暂时无法使用。
                </div>
            @elseif (! $online)
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    没有连上本机的音乐服务，搜索会失败。服务器上执行
                    <code class="rounded bg-rose-100 px-1.5 py-0.5 text-xs">npm start</code>
                    启动 <code class="rounded bg-rose-100 px-1.5 py-0.5 text-xs">music-service</code> 后再试。
                </div>
            @endif

            {{-- 搜索条件 --}}
            <section class="tool-card">
                <div class="flex flex-wrap gap-2">
                    <input id="music-keyword" type="search" autocomplete="off"
                           class="tool-input min-w-[14rem] flex-1"
                           placeholder="输入歌名、歌手或专辑，回车即可搜索">
                    <button type="button" id="music-run" class="tool-btn" @disabled(! $enabled)>搜索</button>
                </div>

                <div class="mt-3.5 flex flex-wrap items-center gap-x-4 gap-y-2">
                    <span class="text-xs font-semibold tracking-wide text-slate-500">搜索平台</span>
                    @foreach ($platforms as $platform)
                        <label class="flex items-center gap-1.5 text-sm text-slate-600">
                            <input type="checkbox" data-music-site value="{{ $platform['key'] }}" checked
                                   class="rounded border-slate-300" @disabled(! $enabled)>
                            {{ $platform['label'] }}
                            @unless ($platform['playable'])
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-400">仅搜索</span>
                            @endunless
                        </label>
                    @endforeach
                </div>

                <p class="tool-hint">
                    试听地址由服务端解析后经站内转发（平台直链多为 http，直接播会被浏览器拦掉），音频不落盘、只做转发。
                </p>
            </section>

            {{-- 试听器：选中某首歌后才显示 --}}
            <section id="music-player-card" class="tool-card hidden">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="tool-label mb-0">正在试听</h2>
                    <span id="music-player-meta" class="text-xs text-slate-400"></span>
                </div>

                <div class="mt-3 flex items-center gap-3">
                    <div class="min-w-0 flex-1">
                        <p id="music-player-name" class="truncate text-sm font-medium text-slate-800"></p>
                        <p id="music-player-artist" class="truncate text-xs text-slate-400"></p>
                    </div>
                </div>

                {{-- 原生的 audio controls 在移动端体验最稳，不另外造轮子 --}}
                <audio id="music-audio" controls preload="none" class="mt-3 w-full"></audio>
                <p id="music-player-tip" class="tool-hint"></p>
            </section>

            {{-- 结果 --}}
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="tool-label mb-0">搜索结果</h2>
                    <div id="music-summary" class="flex flex-wrap gap-1.5"></div>
                </div>

                <div id="music-status" class="mt-3"></div>

                <p id="music-empty"
                   class="mt-3 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-400">
                    还没有搜索，先输入歌名或歌手试试
                </p>

                {{-- 平台切换：标签与面板都由搜索结果动态生成，切换交给 initTabs() 的事件委托 --}}
                <div id="music-results" class="mt-4 hidden">
                    <div id="music-tabs" data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1"></div>
                    <div id="music-panels" class="mt-1"></div>
                </div>
            </section>

            {{-- 说明 --}}
            <section class="tool-card">
                <h2 class="tool-label">使用说明</h2>
                <ul class="mt-3 space-y-1.5 text-sm leading-relaxed text-slate-500">
                    <li>· 搜索与地址解析由本站自建的音乐服务完成，不经过第三方公开接口，也没有广告与跳转。</li>
                    <li>· 结果<strong class="font-medium text-slate-600">按平台分标签页</strong>展示，点标签切换平台即可看到该平台的全部结果。</li>
                    <li>· 每首歌右侧的<strong class="font-medium text-slate-600">「原站」</strong>会跳到该平台的原曲页面，可以用官方客户端收听。</li>
                    <li>· <strong class="font-medium text-slate-600">只有免费曲目能站内试听</strong>：平台对需要付费或版权受限的曲子会明确拒绝，此时会提示「需要付费」，换一首即可。</li>
                    <li>· 网易云音乐当前只做搜索展示，不提供站内试听，请用「去原站收听」到该平台官方客户端。</li>
                    <li>· 试听是站内转发，音频不会保存到服务器；已解析的地址带签名与有效期，过期后重新点「试听」即可。</li>
                    <li>· 本工具仅供个人试听与检索使用，请勿用于下载或传播。</li>
                </ul>
            </section>
        </div>
    </div>
@endsection
