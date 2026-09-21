@extends('layouts.site')

@section('title', '生成与转换工具')
@section('description', '在线生成 UUID、随机密码、随机字符串与占位文本，并提供时间戳、颜色、进制之间的相互转换。')

@push('vite')
    @vite('resources/js/tools/generate.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">生成与转换</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">生成与转换工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            UUID、随机密码、随机字符串、占位文本，以及时间戳、颜色、进制转换。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="inline-flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="generate">生成器</button>
                <button type="button" class="tool-tab" data-tab="convert">转换器</button>
            </div>

            {{-- 生成器 --}}
            <div data-panel="generate" class="space-y-5">
                <section class="tool-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">UUID v4</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#uuid-output">复制</button>
                            <button type="button" class="tool-chip" data-download="#uuid-output" data-filename="uuid.txt">下载</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-x-5 gap-y-3">
                        <div>
                            <label for="uuid-count" class="tool-label">数量</label>
                            <input id="uuid-count" type="number" min="1" max="100" value="5" class="tool-input w-28">
                        </div>

                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input id="uuid-upper" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            大写
                        </label>

                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input id="uuid-no-hyphens" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            去掉横线
                        </label>

                        <button type="button" id="uuid-generate" class="tool-btn">重新生成</button>
                    </div>

                    <pre id="uuid-output" data-output class="tool-output" style="min-height: 7rem"></pre>
                    <p id="uuid-status" class="hidden"></p>
                </section>

                <section class="tool-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">随机密码</h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="pwd-strength" class="text-xs font-medium text-slate-400"></span>
                            <button type="button" class="tool-chip" data-copy="#pwd-output" data-copy-message="已复制全部密码">复制全部</button>
                            <button type="button" class="tool-chip" data-download="#pwd-output" data-filename="passwords.txt">下载</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="self-center text-xs text-slate-400">强度预设：</span>
                        <button type="button" class="tool-chip" data-preset="pin">纯数字 PIN</button>
                        <button type="button" class="tool-chip" data-preset="easy">简单</button>
                        <button type="button" class="tool-chip" data-preset="normal">普通</button>
                        <button type="button" class="tool-chip" data-preset="strong">强</button>
                        <button type="button" class="tool-chip" data-preset="ultra">极强</button>
                    </div>

                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                        <div id="pwd-strength-bar" class="h-full w-0 rounded-full bg-slate-300 transition-all duration-300"></div>
                    </div>

                    <div class="flex flex-wrap items-end gap-x-5 gap-y-3">
                        <div class="w-full sm:w-64">
                            <label for="pwd-length" class="tool-label">长度：<span id="pwd-length-label">16 位</span></label>
                            <input id="pwd-length" type="range" min="4" max="64" value="16" class="w-full accent-indigo-600">
                        </div>

                        <div>
                            <label for="pwd-count" class="tool-label">数量</label>
                            <input id="pwd-count" type="number" min="1" max="20" value="5" class="tool-input w-24">
                        </div>

                        <button type="button" id="pwd-generate" class="tool-btn">重新生成</button>
                    </div>

                    <div class="flex flex-wrap gap-x-5 gap-y-2 text-sm text-slate-600">
                        <label class="flex items-center gap-2">
                            <input id="pwd-lower" type="checkbox" checked class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            小写字母
                        </label>
                        <label class="flex items-center gap-2">
                            <input id="pwd-upper" type="checkbox" checked class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            大写字母
                        </label>
                        <label class="flex items-center gap-2">
                            <input id="pwd-digits" type="checkbox" checked class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            数字
                        </label>
                        <label class="flex items-center gap-2">
                            <input id="pwd-symbols" type="checkbox" checked class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            符号
                        </label>
                        <label class="flex items-center gap-2">
                            <input id="pwd-exclude" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            排除易混淆字符（Il1O0o）
                        </label>
                    </div>

                    <div id="pwd-list" class="space-y-2"></div>

                    {{-- 纯文本副本：供「复制全部 / 下载」使用 --}}
                    <pre id="pwd-output" data-output class="hidden"></pre>
                    <p id="pwd-status" class="hidden"></p>
                </section>

                <section class="tool-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">随机字符串</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#rand-output">复制</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-4">
                        <div>
                            <label for="rand-length" class="tool-label">长度</label>
                            <input id="rand-length" type="number" min="1" max="512" value="24" class="tool-input w-28">
                        </div>

                        <div class="min-w-[14rem] flex-1">
                            <label for="rand-charset" class="tool-label">字符集</label>
                            <input id="rand-charset" type="text" class="tool-input font-mono text-xs"
                                   value="abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789">
                        </div>

                        <button type="button" id="rand-generate" class="tool-btn">生成</button>
                    </div>

                    <pre id="rand-output" data-output class="tool-output break-all" style="min-height: 4rem"></pre>
                    <p id="rand-status" class="hidden"></p>
                </section>

                <section class="tool-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">占位文本</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#lorem-output">复制</button>
                            <button type="button" class="tool-chip" data-download="#lorem-output" data-filename="placeholder.txt">下载</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-4">
                        <div>
                            <label for="lorem-type" class="tool-label">类型</label>
                            <select id="lorem-type" class="tool-select">
                                <option value="cn">中文段落</option>
                                <option value="en">英文 Lorem</option>
                            </select>
                        </div>

                        <div>
                            <label for="lorem-paragraphs" class="tool-label">段数</label>
                            <input id="lorem-paragraphs" type="number" min="1" max="20" value="3" class="tool-input w-24">
                        </div>

                        <div>
                            <label for="lorem-size" class="tool-label"><span id="lorem-size-label">每段句子数</span></label>
                            <input id="lorem-size" type="number" min="1" max="40" value="4" class="tool-input w-28">
                        </div>

                        <button type="button" id="lorem-generate" class="tool-btn">重新生成</button>
                    </div>

                    <pre id="lorem-output" data-output class="tool-output" style="min-height: 9rem"></pre>
                    <p id="lorem-status" class="hidden"></p>
                </section>
            </div>

            {{-- 转换器 --}}
            <div data-panel="convert" class="hidden space-y-5">
                <section class="tool-card space-y-5">
                    <h2 class="text-base font-semibold text-slate-900">时间戳与日期</h2>

                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="tool-label mb-2">当前时间戳</p>
                        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-sm text-slate-600">
                            <span>秒：<span id="now-seconds" class="font-mono text-base font-semibold text-slate-800">—</span></span>
                            <span>毫秒：<span id="now-milliseconds" class="font-mono text-base font-semibold text-slate-800">—</span></span>
                            <button type="button" class="tool-chip" data-copy="#now-seconds" data-copy-message="秒级时间戳已复制">复制秒</button>
                            <button type="button" class="tool-chip" data-copy="#now-milliseconds" data-copy-message="毫秒时间戳已复制">复制毫秒</button>
                        </div>
                    </div>

                    <div class="grid gap-5 xl:grid-cols-2">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-end gap-3">
                                <div class="min-w-[10rem] flex-1">
                                    <label for="ts-input" class="tool-label">时间戳 → 日期</label>
                                    <input id="ts-input" type="text" class="tool-input font-mono"
                                           placeholder="例如 1758326400">
                                </div>
                                <div>
                                    <label for="ts-unit" class="tool-label">单位</label>
                                    <select id="ts-unit" class="tool-select">
                                        <option value="second">秒</option>
                                        <option value="millisecond">毫秒</option>
                                    </select>
                                </div>
                            </div>

                            <pre id="ts-output" data-output class="tool-output" style="min-height: 8rem"></pre>
                            <p id="ts-status" class="hidden"></p>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label for="dt-input" class="tool-label">日期 → 时间戳</label>
                                <input id="dt-input" type="datetime-local" class="tool-input">
                                <p class="tool-hint">按浏览器所在时区解析。</p>
                            </div>

                            <pre id="dt-output" data-output class="tool-output" style="min-height: 6rem"></pre>
                            <p id="dt-status" class="hidden"></p>
                        </div>
                    </div>
                </section>

                <section class="tool-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">颜色转换</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#color-output">复制全部</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-4">
                        <div>
                            <label for="color-picker" class="tool-label">取色器</label>
                            <input id="color-picker" type="color" value="#4f46e5"
                                   class="h-11 w-24 cursor-pointer rounded-xl border border-slate-200 bg-white p-1">
                        </div>

                        <div class="min-w-[14rem] flex-1">
                            <label for="color-text" class="tool-label">颜色值（#hex / rgb() / hsl()）</label>
                            <input id="color-text" type="text" class="tool-input font-mono" value="#4f46e5">
                        </div>

                        <div class="flex items-center gap-3">
                            <span id="color-swatch" class="h-11 w-16 rounded-xl border border-slate-200 bg-indigo-600"></span>
                        </div>
                    </div>

                    <pre id="color-output" data-output class="tool-output" style="min-height: 6rem"></pre>
                    <p id="color-status" class="hidden"></p>
                </section>

                <section class="tool-card space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-semibold text-slate-900">进制转换</h2>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#base-output">复制</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-4">
                        <div class="min-w-[12rem] flex-1">
                            <label for="base-value" class="tool-label">数值</label>
                            <input id="base-value" type="text" class="tool-input font-mono" value="255">
                        </div>

                        <div>
                            <label for="base-from" class="tool-label">原进制</label>
                            <input id="base-from" type="number" min="2" max="36" value="10" class="tool-input w-24">
                        </div>

                        <div>
                            <label for="base-to" class="tool-label">目标进制</label>
                            <input id="base-to" type="number" min="2" max="36" value="16" class="tool-input w-24">
                        </div>
                    </div>

                    <pre id="base-output" data-output class="tool-output break-all" style="min-height: 4rem"></pre>
                    <p id="base-status" class="hidden"></p>
                    <p class="tool-hint">支持 2 - 36 进制，内部使用 BigInt 计算，可处理超出常规整数范围的数值。</p>
                </section>
            </div>

            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">说明</h2>
                <p>· 随机数使用浏览器加密级随机源（crypto.getRandomValues），可用于生成口令，密码请自行妥善保存。</p>
                <p>· 时间戳转换按浏览器所在时区显示本地时间，同时给出 UTC 与 ISO 8601 结果。</p>
                <p>· 进制转换支持负数与大整数，小数暂不支持。</p>
            </section>
        </div>
    </div>
@endsection
