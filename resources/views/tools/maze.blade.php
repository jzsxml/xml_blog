@extends('layouts.site')

@section('title', '迷宫生成器')
@section('description', '在线生成迷宫：三种算法可选，支持递归回溯、Prim、Kruskal，可一键显示最短路径答案并导出高清 PNG，全部在浏览器本地生成。')

@push('vite')
    @vite('resources/js/tools/maze.js')
@endpush

@section('content')
    @include('tools.partials.nav')

    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">迷宫生成器</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">迷宫生成器</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            选好宽高与算法就能生成一张没有环路的迷宫，绿色是入口、红色是出口，可以显示答案并导出 PNG。
        </p>
    </header>

    <div data-tool class="space-y-5">
        <div class="grid gap-5 xl:grid-cols-[21rem_minmax(0,1fr)]">
            <section class="tool-card space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="maze-width" class="tool-label">宽（格）</label>
                        <input id="maze-width" type="number" min="5" max="60" step="1" value="25" class="tool-input">
                    </div>
                    <div>
                        <label for="maze-height" class="tool-label">高（格）</label>
                        <input id="maze-height" type="number" min="5" max="60" step="1" value="18" class="tool-input">
                    </div>
                    <div class="col-span-2">
                        <label for="maze-algorithm" class="tool-label">生成算法</label>
                        <select id="maze-algorithm" class="tool-input"></select>
                    </div>
                </div>

                <label class="flex cursor-pointer items-start gap-2 text-sm text-slate-600">
                    <input id="maze-braid" type="checkbox" class="mt-0.5 accent-indigo-600">
                    <span>
                        打通死胡同
                        <span class="block text-xs text-slate-400">死胡同会被随机敲开，走起来更松散，也更适合给小朋友玩。</span>
                    </span>
                </label>

                <div class="flex flex-wrap gap-2">
                    <button type="button" id="maze-generate" class="tool-btn">生成迷宫</button>
                    <button type="button" id="maze-solution" class="tool-btn-ghost" disabled>显示答案</button>
                    <button type="button" id="maze-download" class="tool-btn-ghost" disabled>下载 PNG</button>
                </div>

                <p id="maze-status" class="hidden"></p>
            </section>

            <section class="tool-card">
                <div class="flex min-h-64 items-center justify-center overflow-hidden">
                    <canvas id="maze-canvas" class="mx-auto block hidden rounded-lg border border-slate-200"></canvas>
                    <p id="maze-empty" class="py-10 text-center text-xs text-slate-400">选择宽高后点「生成迷宫」</p>
                </div>
            </section>
        </div>

        <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
            <h2 class="text-base font-semibold text-slate-900">说明</h2>
            <p>· 三种算法都会生成「完美迷宫」：任意两格之间只有一条通路，不存在环路，所以一定有解。</p>
            <p>· 递归回溯的走廊最长、岔路最少；Prim 与 Kruskal 的分叉更多，看起来更“乱”一些。</p>
            <p>· 墙和答案都画在 canvas 上，导出的 PNG 是 2 倍分辨率，打印或放进讲义都够清晰。</p>
            <p>· 生成与求解都在浏览器本地完成，不会产生任何请求。</p>
        </section>
    </div>
@endsection
