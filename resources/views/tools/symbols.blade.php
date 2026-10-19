@extends('layouts.site')

@section('title', '颜文字与特殊符号大全')
@section('description', '在线颜文字大全与特殊符号大全：开心、难过、害羞等分类颜文字，箭头、数学、货币、标点、单位、序号、图形、星座等特殊符号，支持搜索与点击复制。')

@push('vite')
    @vite('resources/js/tools/symbols.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">颜文字与特殊符号</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">颜文字与特殊符号大全</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            按情绪与用途分类整理的颜文字和特殊符号，点一下即可复制到剪贴板，适合聊天、文案、昵称与社交平台简介。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <section class="tool-card space-y-3">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <input id="sym-search" type="search" placeholder="搜索符号或分类，例如 开心 / 箭头 / ♥"
                       autocomplete="off"
                       class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-700 outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <button type="button" id="sym-clear" class="tool-chip hidden shrink-0 justify-center">清空搜索</button>
            </div>

            <div id="sym-chips" class="flex flex-wrap gap-1.5"></div>

            <p class="text-xs text-slate-400">点击任意符号即可复制 · <span id="sym-count">共 0 个</span></p>
        </section>

        <div id="sym-groups" class="space-y-5"></div>

        <div id="sym-empty" class="hidden rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <p class="text-sm text-slate-500">没有找到匹配的符号，换个关键词试试。</p>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">使用提示</h2>
            <p>· 颜文字在不同字体、不同系统下的宽度可能略有差异，发到聊天软件后一般会自动对齐。</p>
            <p>· 特殊符号大多属于 Unicode 字符，可以直接粘贴到昵称、签名、表格或代码注释里。</p>
            <p>· 复制到只支持部分字符的平台时，个别符号可能显示为方块，换用常见符号即可。</p>
        </section>
    </div>
@endsection
