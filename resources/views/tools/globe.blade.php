@extends('layouts.site')

@section('title', '3D 地球')
@section('description', '基于开源库 cobe 实时渲染的 3D 地球：标记北京、上海、纽约、伦敦等全球主要城市，自动旋转，也可拖动自由查看任意区域，全部在浏览器本地绘制。')

@push('vite')
    @vite('resources/js/tools/globe.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">设备与生活</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">3D 地球</h1>
        <p class="mt-1.5 text-sm leading-relaxed text-slate-500">
            基于开源库 cobe（WebGL）实时渲染的 3D 地球，标记了全球主要城市。拖动地球可自由旋转视角，松开后恢复自动旋转；
            全部在浏览器本地绘制，不请求任何地图服务，也不会上传任何数据。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div class="space-y-5">
            <section class="tool-card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="tool-label mb-0">地球</h2>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="globe-toggle" class="tool-chip">暂停旋转</button>
                        <button type="button" id="globe-reset" class="tool-chip">重置视角</button>
                        <button type="button" id="globe-labels-toggle" class="tool-chip">隐藏标签</button>
                        <button type="button" id="globe-fullscreen" class="tool-chip gap-1 whitespace-nowrap">
                            <span aria-hidden="true">⛶</span><span id="globe-fullscreen-label">全屏</span>
                        </button>
                    </div>
                </div>

                <div id="globe-stage" class="mt-4 grid place-items-center rounded-2xl bg-slate-50 p-4 sm:p-6">
                    <div id="globe-frame" class="relative aspect-square w-full max-w-[34rem]">
                        <canvas id="globe-canvas" class="absolute inset-0 h-full w-full" style="cursor: grab"></canvas>
                        <div id="globe-labels" class="absolute inset-0"></div>
                    </div>
                </div>

                <p class="mt-3 text-xs leading-relaxed text-slate-400">
                    拖动可旋转到任意角度；点蓝色圆点（或圆点旁的国家名）查看该国的首都、人口、时区等详情。
                    点「暂停旋转」定格画面，「重置视角」回到初始朝向，「隐藏标签」可只看地球，「全屏」放大观看（再点一次或按 Esc 退出）。
                </p>
            </section>

            <section class="tool-card">
                <h2 class="tool-label">关于这个地球</h2>
                <ul class="mt-3 grid gap-2 text-sm leading-relaxed text-slate-500 sm:grid-cols-3">
                    <li class="rounded-xl bg-slate-50 px-4 py-3">
                        渲染引擎来自开源项目 cobe（MIT 许可），零依赖、约 5KB，是 GitHub 首页地球所用方案。
                    </li>
                    <li class="rounded-xl bg-slate-50 px-4 py-3">
                        大陆轮廓由地图采样点构成；国家标签与城市标记均按真实经纬度投影，位置与地球一致，转到背面的会自动隐藏。
                    </li>
                    <li class="rounded-xl bg-slate-50 px-4 py-3">
                        点击国家旁边的蓝点可查看首都、所属大洲、人口、时区与坐标；数据来自公开资料，仅作概览参考。
                    </li>
                    <li class="rounded-xl bg-slate-50 px-4 py-3">
                        需要浏览器支持 WebGL；若画面空白，可尝试更新浏览器或开启硬件加速。
                    </li>
                </ul>
            </section>
        </div>
    </div>
@endsection
