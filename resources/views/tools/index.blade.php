@extends('layouts.site')

@section('title', '在线工具')
@section('description', '开发调试、文本与中文处理、编码加密、数字随机、日期时间、图片文档、视频、网络与设备检测等常用在线工具集合。')

@push('vite')
    @vite('resources/js/blog-tools.js')
@endpush

@section('content')
    @php
        // 分类与卡片元数据统一来自 config/tools.php（单一数据源），调整分类只改配置
        $catalog = config('tools.catalog');
        $groups = config('tools.groups');
        $toolCount = count($catalog);
        // 统一线性图标；没有配置的工具回退到 catalog 里的 emoji / 文字
        $toolIcons = config('tool-icons');
    @endphp

    <header class="relative isolate mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 px-6 py-10 text-white sm:px-10">
        {{-- 电路走线 + 数据脉冲：纯装饰动效（鼠标靠近会点亮走线），逻辑见 resources/js/blog-tools.js --}}
        <canvas data-tools-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        {{-- 两团柔光垫底，让走线的冷色更有层次 --}}
        <div aria-hidden="true" class="pointer-events-none absolute top-1/2 -right-16 h-72 w-72 -translate-y-1/2 rounded-full bg-indigo-400/20 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 -left-10 h-56 w-56 rounded-full bg-violet-500/20 blur-3xl"></div>

        <div class="relative z-10">
            <p class="text-sm font-medium uppercase tracking-widest text-indigo-200">Online Tools</p>
            <h1 class="mt-3 text-3xl font-bold sm:text-4xl">在线工具集合</h1>
            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                共 {{ $toolCount }} 个工具，按用途分为 {{ count($groups) }} 类，可搜索关键词或按分类浏览。大部分在浏览器本地完成，
                汉字拼音、简繁转换、金额大写、IP 查询、身份证解析、手机号归属地、天气查询、视频解析、图片处理、PDF 处理与视频处理由服务端接口计算，数据不会长期保存。
            </p>
        </div>
    </header>

    {{-- 分类速览：点击跳转到对应分组 --}}
    <nav class="mb-5 flex flex-wrap gap-2">
        @foreach (array_keys($groups) as $index => $groupName)
            <a href="#tool-group-{{ $index + 1 }}" class="tool-chip">
                {{ $groupName }}
                <span class="text-slate-400">{{ count($groups[$groupName]) }}</span>
            </a>
        @endforeach
    </nav>

    {{-- 工具搜索 + 最近使用（记录保存在浏览器本地） --}}
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <input type="search" data-tool-search placeholder="搜索工具：名称、用途、标签…"
               class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 sm:max-w-md">
        <span data-tool-search-count class="text-sm text-slate-400"></span>
        <kbd class="hidden rounded-md border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-medium text-slate-400 sm:inline">
            按 / 或 Ctrl K 搜索
        </kbd>
        <button type="button" data-tool-search-clear class="hidden text-sm text-slate-400 transition hover:text-slate-600">清空关键词</button>
    </div>

    <section data-recent-tools class="mb-8 hidden rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-slate-800">最近使用</h2>
            <button type="button" data-recent-clear class="text-xs text-slate-400 transition hover:text-rose-500">清空记录</button>
        </div>
        <ul data-recent-list class="mt-3 grid gap-1.5 sm:grid-cols-2 lg:grid-cols-3"></ul>
    </section>

    <div data-tool-search-empty class="mb-8 hidden rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
        <p class="text-slate-500">没有找到匹配的工具，换个关键词试试。</p>
    </div>

    @foreach ($groups as $groupName => $routes)
        <section id="tool-group-{{ $loop->iteration }}" class="mb-8 scroll-mt-24" data-tool-section>
            <div class="mb-4 flex items-center gap-3">
                <h2 class="text-lg font-semibold text-slate-900">{{ $groupName }}</h2>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-500">{{ count($routes) }} 个工具</span>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($routes as $route)
                    @php $tool = $catalog[$route]; @endphp
                    <a href="{{ route($route) }}"
                       data-tool-item
                       data-tool-link
                       data-tool-route="{{ $route }}"
                       data-tool-name="{{ $tool['name'] }}"
                       data-tool-keywords="{{ $tool['name'] }} {{ $tool['desc'] }} {{ implode(' ', $tool['tags']) }}"
                       class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br {{ $tool['color'] }} text-white shadow-sm ring-1 ring-white/15">
                            @if ($iconSvg = $toolIcons[$route] ?? null)
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    {!! $iconSvg !!}
                                </svg>
                            @else
                                <span class="text-sm font-bold leading-none">{{ $tool['icon'] }}</span>
                            @endif
                        </span>

                        <h3 class="mt-4 text-lg font-semibold text-slate-900 transition group-hover:text-indigo-600">
                            {{ $tool['name'] }}
                        </h3>

                        <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-500">{{ $tool['desc'] }}</p>

                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @foreach ($tool['tags'] as $tag)
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500">{{ $tag }}</span>
                            @endforeach
                        </div>

                        <span class="mt-4 text-sm font-medium text-indigo-600">开始使用 →</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="mt-2 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-base font-semibold text-slate-900">使用说明</h2>
        <ul class="mt-3 grid gap-2 text-sm leading-relaxed text-slate-500 sm:grid-cols-3">
            <li class="rounded-xl bg-slate-50 px-4 py-3">收集的工具均在网络收集，如有侵权联系马上删除</li>
            <li class="rounded-xl bg-slate-50 px-4 py-3">在线工具仅供学习交流使用，非商业用途</li>
            <li class="rounded-xl bg-slate-50 px-4 py-3">需要更多现在工具请通过「关于我们」页面反馈</li>
        </ul>
    </div>

    @push('vite')
        @vite('resources/js/tools/index.js')
    @endpush
@endsection
