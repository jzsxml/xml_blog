@extends('layouts.site')

@section('title', '化学元素周期表')
@section('description', '在线化学元素周期表：118 种元素的原子序数、符号、中文名、相对原子质量、类别、周期与族，支持搜索与按类别筛选，手机可横向滑动查看。')

@push('vite')
    @vite('resources/js/tools/periodic-table.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">化学元素周期表</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">化学元素周期表</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            118 种元素的完整周期表，按 18 族排列，镧系与锕系单独成行。点元素查看原子序数、相对原子质量、周期与族。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <section class="tool-card space-y-3">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <input id="pt-search" type="search" placeholder="搜索元素：氢 / H / 1 / 稀有气体"
                       autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <button type="button" id="pt-reset" class="tool-chip hidden shrink-0 justify-center">清除筛选</button>
            </div>

            <div id="pt-chips" class="flex flex-wrap gap-1.5"></div>

            <p id="pt-count" class="text-xs text-slate-400">匹配 118 / 118 个元素</p>
        </section>

        <div class="grid min-w-0 gap-5 xl:grid-cols-[minmax(0,1fr)_19rem]">
            <section class="tool-card min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">元素周期表</h2>
                    <span class="text-xs text-slate-400">手机上可左右滑动</span>
                </div>

                <div class="pt-scroll mt-3">
                    <div id="pt-board" class="pt-board" role="grid" aria-label="元素周期表"></div>
                </div>

                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-[11px] text-slate-500">
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-rose-500"></span>碱金属</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-orange-500"></span>碱土金属</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-sky-500"></span>过渡金属</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-teal-500"></span>后过渡金属</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-lime-500"></span>类金属</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>非金属</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-500"></span>卤素</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-violet-500"></span>稀有气体</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-fuchsia-500"></span>镧系</span>
                    <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-pink-500"></span>锕系</span>
                </div>
            </section>

            <aside class="tool-card">
                <h2 class="text-base font-semibold text-slate-900">元素详情</h2>
                <div id="pt-detail" class="mt-3 text-sm text-slate-400">点击任意元素查看详情</div>
                <div id="pt-empty" class="mt-3 hidden rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-xs text-slate-500">
                    没有找到匹配的元素，换个关键词试试。
                </div>

                <div class="mt-5 rounded-xl bg-slate-50 p-3 text-[11px] leading-relaxed text-slate-400">
                    相对原子质量取常用值；放射性元素取最长寿命同位素的质量数，因此部分数值为整数。
                </div>
            </aside>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 第 6 周期第 3 族位置留给镧系，第 7 周期第 3 族位置留给锕系，两系在表格下方单独展开。</p>
            <p>· 类别按常见的「碱金属 / 碱土金属 / 过渡金属 / 后过渡金属 / 类金属 / 非金属 / 卤素 / 稀有气体」划分，部分元素的归类在不同教材中略有差异。</p>
            <p>· 搜索支持中文名、元素符号、原子序数和类别名称，例如输入「8」「O」或「氧」都能定位到氧。</p>
        </section>
    </div>
@endsection
