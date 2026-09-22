@extends('layouts.site')

@section('title', '随机数工具')
@section('description', '在线随机数生成器：指定范围、数量、小数位与去重生成随机数，随机字符串与密码（自定义字符集、排除易混淆字符），UUID v4 / v7、ULID、NanoID、短 ID 生成，以及抽签、洗牌与掷骰子。')

@push('vite')
    @vite('resources/js/tools/random.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">随机数工具</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">随机数工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">全部基于浏览器加密安全随机源（CSPRNG）生成，可用于抽奖、验证码、密钥与测试数据。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="number">随机数生成器</button>
                <button type="button" class="tool-tab" data-tab="string">随机字符串 / 密码</button>
                <button type="button" class="tool-tab" data-tab="id">ID 生成</button>
                <button type="button" class="tool-tab" data-tab="draw">抽签与洗牌</button>
            </div>

            {{-- 随机数生成器 --}}
            <div data-panel="number" class="space-y-5">
                <section class="tool-card">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="rn-min" class="tool-label">最小值</label>
                            <input id="rn-min" type="number" class="tool-input" value="1">
                        </div>
                        <div>
                            <label for="rn-max" class="tool-label">最大值</label>
                            <input id="rn-max" type="number" class="tool-input" value="100">
                        </div>
                        <div>
                            <label for="rn-count" class="tool-label">数量</label>
                            <input id="rn-count" type="number" min="1" max="100000" class="tool-input" value="10">
                        </div>
                        <div>
                            <label for="rn-decimals" class="tool-label">小数位</label>
                            <select id="rn-decimals" class="tool-select w-full">
                                <option value="0">整数</option>
                                <option value="1">1 位</option>
                                <option value="2">2 位</option>
                                <option value="3">3 位</option>
                                <option value="4">4 位</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2"><input id="rn-unique" type="checkbox" class="rounded border-slate-300"> 不重复</label>
                        <label class="flex items-center gap-2"><input id="rn-letter" type="checkbox" class="rounded border-slate-300"> 同时生成字母编号（A、B、C…）</label>
                        <div class="flex items-center gap-2">
                            <span>排序</span>
                            <select id="rn-sort" class="tool-select">
                                <option value="none">保持生成顺序</option>
                                <option value="asc">升序</option>
                                <option value="desc">降序</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" id="rn-generate" class="tool-btn">生成随机数</button>
                        <button type="button" class="tool-chip" data-copy="#rn-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#rn-output" data-filename="random.txt">下载</button>
                    </div>

                    <div id="rn-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">生成结果</h2>
                    <div id="rn-list" class="mt-3 flex flex-wrap gap-2"></div>
                    <pre id="rn-output" data-output class="tool-output mt-3" style="min-height: 8rem"></pre>
                </section>
            </div>

            {{-- 随机字符串 / 密码 --}}
            <div data-panel="string" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="rs-length" class="tool-label">长度：<span id="rs-length-label">16</span> 位</label>
                            <input id="rs-length" type="range" min="4" max="128" value="16" class="w-full accent-indigo-600">
                        </div>
                        <div>
                            <label for="rs-count" class="tool-label">生成条数</label>
                            <input id="rs-count" type="number" min="1" max="100" class="tool-input" value="5">
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2"><input id="rs-lower" type="checkbox" checked class="rounded border-slate-300"> 小写字母</label>
                        <label class="flex items-center gap-2"><input id="rs-upper" type="checkbox" checked class="rounded border-slate-300"> 大写字母</label>
                        <label class="flex items-center gap-2"><input id="rs-digits" type="checkbox" checked class="rounded border-slate-300"> 数字</label>
                        <label class="flex items-center gap-2"><input id="rs-symbol" type="checkbox" class="rounded border-slate-300"> 特殊符号</label>
                        <label class="flex items-center gap-2"><input id="rs-ambiguous" type="checkbox" checked class="rounded border-slate-300"> 排除易混淆字符（I l 1 O 0 o）</label>
                        <label class="flex items-center gap-2"><input id="rs-require" type="checkbox" checked class="rounded border-slate-300"> 每类字符至少出现一次</label>
                    </div>

                    <div class="mt-3">
                        <label for="rs-custom" class="tool-label">自定义字符集（追加，可留空）</label>
                        <input id="rs-custom" class="tool-input" placeholder="例如 甲乙丙丁戊己庚辛">
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" id="rs-generate" class="tool-btn">生成</button>
                        <button type="button" class="tool-chip" data-copy="#rs-output">复制全部</button>
                    </div>

                    <div id="rs-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">生成结果</h2>
                    <div id="rs-list" class="mt-3 space-y-2"></div>
                    <pre id="rs-output" data-output class="tool-output mt-3 hidden"></pre>
                    <div id="rs-strength" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- ID 生成 --}}
            <div data-panel="id" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="id-type" class="tool-label">类型</label>
                            <select id="id-type" class="tool-select w-full">
                                <option value="uuid4">UUID v4（随机）</option>
                                <option value="uuid7">UUID v7（时间有序）</option>
                                <option value="ulid">ULID（时间有序）</option>
                                <option value="nanoid">NanoID（URL 安全）</option>
                                <option value="objectid">ObjectId（MongoDB 风格）</option>
                                <option value="short">短 ID（邀请码风格）</option>
                            </select>
                        </div>
                        <div>
                            <label for="id-size" class="tool-label">长度（NanoID / 短 ID）</label>
                            <input id="id-size" type="number" min="4" max="64" class="tool-input" value="21">
                        </div>
                        <div>
                            <label for="id-count" class="tool-label">数量</label>
                            <input id="id-count" type="number" min="1" max="1000" class="tool-input" value="10">
                        </div>
                        <div class="flex items-end gap-4 pb-1 text-sm text-slate-600">
                            <label class="flex items-center gap-2"><input id="id-upper" type="checkbox" class="rounded border-slate-300"> 转大写</label>
                            <label class="flex items-center gap-2"><input id="id-hyphen" type="checkbox" checked class="rounded border-slate-300"> 带连字符</label>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" id="id-generate" class="tool-btn">生成</button>
                        <button type="button" class="tool-chip" data-copy="#id-output">复制</button>
                        <button type="button" class="tool-chip" data-download="#id-output" data-filename="ids.txt">下载</button>
                    </div>

                    <div id="id-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">生成结果</h2>
                    <pre id="id-output" data-output class="tool-output mt-2" style="min-height: 9rem"></pre>
                </section>
            </div>

            {{-- 抽签与洗牌 --}}
            <div data-panel="draw" class="hidden space-y-5">
                <section class="tool-card">
                    <label for="draw-list" class="tool-label">候选名单（每行一个）</label>
                    <textarea id="draw-list" class="tool-area mt-2" style="min-height: 8rem">张三
李四
王五
赵六
钱七
孙八</textarea>

                    <div class="mt-3 flex flex-wrap items-end gap-3">
                        <div>
                            <label for="draw-count" class="tool-label">抽取人数</label>
                            <input id="draw-count" type="number" min="1" class="tool-input" value="1">
                        </div>
                        <button type="button" id="draw-run" class="tool-btn">抽取</button>
                        <button type="button" id="draw-shuffle" class="tool-btn-ghost">整体洗牌</button>
                        <button type="button" class="tool-chip" data-copy="#draw-output">复制结果</button>
                    </div>

                    <div id="draw-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">结果</h2>
                    <div id="draw-result" class="mt-3 flex flex-wrap gap-2"></div>
                    <pre id="draw-output" data-output class="tool-output mt-3" style="min-height: 6rem"></pre>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">掷骰子</h2>
                    <div class="mt-3 flex flex-wrap items-end gap-3">
                        <div>
                            <label for="dice-count" class="tool-label">骰子个数</label>
                            <input id="dice-count" type="number" min="1" max="100" class="tool-input" value="2">
                        </div>
                        <div>
                            <label for="dice-sides" class="tool-label">每颗面数</label>
                            <input id="dice-sides" type="number" min="2" max="1000" class="tool-input" value="6">
                        </div>
                        <button type="button" id="dice-run" class="tool-btn">投掷</button>
                    </div>
                    <div id="dice-result" class="mt-3"></div>
                </section>
            </div>
        </div>
    </div>
@endsection
