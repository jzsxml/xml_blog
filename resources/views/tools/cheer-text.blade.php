@extends('layouts.site')

@section('title', '应援文字')
@section('description', '在线应援文字生成器：把手机或电脑变成全屏应援灯牌，支持静态、滚动、闪烁、呼吸效果，自定义字号、颜色、背景与字体；适合演唱会、球赛、生日和活动现场，设置自动保存在本地。')

@push('vite')
    @vite('resources/js/tools/cheer-text.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">应援文字</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">应援文字</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            输入想说的话，一键全屏变成应援灯牌。支持滚动、闪烁与呼吸效果，字号、颜色、背景和字体都能调，
            适合演唱会、球赛、生日、接机和毕业典礼；所有设置只保存在本机。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-[21rem_minmax(0,1fr)]">
            <section class="tool-card order-2 space-y-4 xl:order-1">
                <div>
                    <label for="ct-text" class="tool-label">应援文字</label>
                    <textarea id="ct-text" class="tool-input resize-y" rows="3" maxlength="120" placeholder="例如：加油！你是最棒的">加油！你是最棒的</textarea>
                    <p class="tool-hint">支持换行，最多 120 个字。</p>
                </div>

                <div class="flex flex-wrap gap-1.5" id="ct-presets"></div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ct-effect" class="tool-label">显示效果</label>
                        <select id="ct-effect" class="tool-input">
                            <option value="static">静态</option>
                            <option value="scroll">横向滚动</option>
                            <option value="blink">闪烁</option>
                            <option value="breathe">呼吸</option>
                        </select>
                    </div>
                    <div>
                        <label for="ct-font" class="tool-label">字体</label>
                        <select id="ct-font" class="tool-input">
                            <option value="sans">黑体</option>
                            <option value="serif">宋体</option>
                            <option value="kai">楷体</option>
                            <option value="round">圆体</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="ct-size" class="tool-label flex items-center justify-between">
                        <span>字号</span>
                        <output id="ct-size-value" class="text-slate-400">100%</output>
                    </label>
                    <input id="ct-size" type="range" min="40" max="220" step="5" value="100" class="ct-range">
                </div>

                <div id="ct-speed-row">
                    <label for="ct-speed" class="tool-label flex items-center justify-between">
                        <span>滚动速度</span>
                        <output id="ct-speed-value" class="text-slate-400">8 秒</output>
                    </label>
                    <input id="ct-speed" type="range" min="3" max="20" step="1" value="8" class="ct-range">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ct-color" class="tool-label">文字颜色</label>
                        <input id="ct-color" type="color" value="#ffffff" class="ct-color">
                    </div>
                    <div>
                        <label for="ct-bg" class="tool-label">纯色背景</label>
                        <input id="ct-bg" type="color" value="#111827" class="ct-color">
                    </div>
                </div>

                <div>
                    <label for="ct-bg-style" class="tool-label">背景风格</label>
                    <select id="ct-bg-style" class="tool-input">
                        <option value="neon">霓虹</option>
                        <option value="solid">纯色</option>
                        <option value="sunset">日落</option>
                        <option value="starry">星空</option>
                        <option value="led">LED 黑底</option>
                    </select>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <button type="button" class="tool-chip" data-ct-theme="neon" data-text="#ff5ccf" data-bg="#1a0020">荧光粉</button>
                    <button type="button" class="tool-chip" data-ct-theme="neon" data-text="#7dd3fc" data-bg="#00131f">电光蓝</button>
                    <button type="button" class="tool-chip" data-ct-theme="sunset" data-text="#fb923c" data-bg="#1a0b05">日落橙</button>
                    <button type="button" class="tool-chip" data-ct-theme="led" data-text="#86efac" data-bg="#000000">荧光绿</button>
                    <button type="button" class="tool-chip" data-ct-theme="solid" data-text="#ffffff" data-bg="#000000">纯净白</button>
                </div>

                <div class="flex flex-wrap gap-4 text-sm text-slate-600">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="ct-bold" class="size-4 rounded border-slate-300 text-indigo-600" checked>
                        加粗
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="ct-outline" class="size-4 rounded border-slate-300 text-indigo-600">
                        文字描边
                    </label>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="ct-fullscreen" class="tool-btn">全屏应援</button>
                    <button type="button" id="ct-reset" class="tool-btn-ghost">恢复默认</button>
                </div>

                <p class="tool-hint">设置会自动保存在本机；双击预览也可以进入全屏，全屏后按 Esc 退出。</p>
            </section>

            <section class="tool-card order-1 xl:order-2">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">效果预览</h2>
                    <span class="text-xs text-slate-400">双击预览或点「全屏应援」放大</span>
                </div>

                <div id="ct-stage" class="ct-stage" data-effect="static" data-bg="neon">
                    <div class="ct-inner">
                        <div class="ct-track">
                            <span id="ct-text-main" class="ct-text">加油！你是最棒的</span>
                            <span id="ct-text-copy" class="ct-text ct-copy" aria-hidden="true">加油！你是最棒的</span>
                        </div>
                    </div>
                    <button type="button" id="ct-expand" class="ct-expand">全屏</button>
                    <button type="button" id="ct-exit" class="ct-exit hidden">退出全屏</button>
                </div>

                <p class="tool-hint mt-3">滚动模式会无缝循环；闪烁与呼吸适合现场节奏。横屏使用时字号会随屏幕自动放大。</p>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">使用场景</h2>
            <p>· 演唱会、音乐节：输入偶像名字或应援口号，选荧光粉、滚动或闪烁，把手机举起来就是灯牌。</p>
            <p>· 球赛、电竞赛：写队名 + 加油，用 LED 黑底或红蓝配色，全屏放在平板、电视上。</p>
            <p>· 生日、毕业、接机：写上名字和祝福，选星空或日落背景，静态大字最清楚。</p>
            <p>· 文字太长时适当调小字号；滚动模式会自动重复文字，保证连续滚动没有空白。</p>
        </section>
    </div>
@endsection
