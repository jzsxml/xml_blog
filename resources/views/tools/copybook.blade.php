@extends('layouts.site')

@section('title', '字帖生成器')
@section('description', '在线生成田字格 / 米字格 / 回宫格字帖：可直接选人教版（统编版）一至六年级上下册写字表按册填字，也可自行输入汉字，支持逐字拼音、浅灰描红、空心描边与楷体宋体黑体，A4 打印或导出 PNG。')

@push('vite')
    @vite('resources/js/tools/copybook.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">字帖生成器</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">字帖生成器</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            输入要练的字，自动排成 A4 田字格字帖；可以标拼音、选描红样式，打印或保存成 PDF 直接给孩子用。
        </p>
    </header>

    <div data-tool data-endpoint="{{ route('api.tools.pinyin') }}" class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-[21rem_minmax(0,1fr)]">
            <div class="space-y-5">
                <section class="tool-card space-y-3">
                    <div>
                        <label for="cb-grade" class="tool-label">按年级选字（统编版写字表）</label>
                        <div class="flex gap-2">
                            <select id="cb-grade" class="tool-input">
                                <option value="">加载中…</option>
                            </select>
                            <button type="button" id="cb-grade-fill" class="tool-btn-ghost whitespace-nowrap">填入本册</button>
                        </div>
                        <p class="tool-hint">人教版（统编版）一至六年级上下册「写字表」，点「填入本册」会覆盖下面的文本框，填入后仍可自行增删；与课本有出入时以课本为准。</p>
                    </div>

                    <div>
                        <label for="cb-text" class="tool-label">要练的字</label>
                        <textarea id="cb-text" class="tool-area" style="min-height: 9rem"
                                  placeholder="输入汉字，标点与空格会自动忽略">天地玄黄宇宙洪荒日月盈昃辰宿列张</textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="cb-title" class="tool-label">标题</label>
                            <input id="cb-title" type="text" class="tool-input" value="练字" maxlength="20">
                        </div>
                        <div>
                            <label for="cb-repeat" class="tool-label">每字重复</label>
                            <select id="cb-repeat" class="tool-input">
                                @for ($times = 1; $times <= 6; $times++)
                                    <option value="{{ $times }}" @selected($times === 3)>{{ $times }} 遍</option>
                                @endfor
                                <option value="row">整行（每行一个字）</option>
                            </select>
                        </div>
                    </div>

                    <p class="tool-hint">同一个字会连续排「重复次数」格，方便照着描红；选择「整行」时每字占满一整行。格子超过一页会自动分页。</p>
                </section>

                <section class="tool-card space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="cb-grid" class="tool-label">格子</label>
                            <select id="cb-grid" class="tool-input"></select>
                        </div>
                        <div>
                            <label for="cb-cell" class="tool-label">大小</label>
                            <select id="cb-cell" class="tool-input"></select>
                        </div>
                        <div>
                            <label for="cb-font" class="tool-label">字体</label>
                            <select id="cb-font" class="tool-input"></select>
                        </div>
                        <div>
                            <label for="cb-trace" class="tool-label">描红</label>
                            <select id="cb-trace" class="tool-input"></select>
                        </div>
                        <div>
                            <label for="cb-color" class="tool-label">格线颜色</label>
                            <select id="cb-color" class="tool-input">
                                <option value="red">淡红</option>
                                <option value="blue">淡蓝</option>
                                <option value="gray">浅灰</option>
                            </select>
                        </div>
                        <label class="flex items-end gap-2 pb-2 text-sm text-slate-600">
                            <input id="cb-pinyin" type="checkbox" class="accent-indigo-600">
                            标注拼音
                        </label>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" id="cb-generate" class="tool-btn">生成字帖</button>
                        <button type="button" id="cb-print" class="tool-btn-ghost" disabled>打印 / 存 PDF</button>
                    </div>

                    <p id="cb-status" class="hidden"></p>
                </section>
            </div>

            <section class="tool-card">
                <div class="flex items-baseline justify-between gap-2">
                    <span class="tool-label mb-0">预览</span>
                    <span id="cb-meta" class="text-[11px] tabular-nums text-slate-400"></span>
                </div>

                <div id="cb-pages" class="mt-3 space-y-6"></div>
                <p id="cb-empty" class="py-10 text-center text-xs text-slate-400">输入汉字后自动生成预览</p>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 「按年级选字」收录统编版（人教版）一至六年级上下册的「写字表（会写字）」，共约 2500 字，按册填入输入框后仍可自行增删；整理稿与课本个别出入时以课本为准。</p>
            <p>· 字体调用系统自带的楷体 / 宋体 / 黑体：Windows 与 macOS 一般都有，缺少对应字体时会回退到系统衬线体，笔画会略有差别。</p>
            <p>· 勾选「标注拼音」会请求一次本站的拼音接口，按字标注（多音字取默认读音）；接口不可用时会自动生成无拼音版本。</p>
            <p>· 打印会打开一个只含字帖的新窗口，按 A4 分页，不会带上网站导航；在打印对话框里选「另存为 PDF」即可得到电子版。</p>
            <p>· 描红、分页、导出都在浏览器本地完成，输入的汉字不会被保存。</p>
        </section>
    </div>
@endsection
