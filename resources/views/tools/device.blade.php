@extends('layouts.site')

@section('title', '设备测试与生活计算工具')
@section('description', '在线设备检测：键盘按键与 KeyCode、鼠标按键与坐标、麦克风电平、摄像头预览、屏幕分辨率与刷新率测试；并提供单位换算、年龄计算器、房贷计算器与 BMI 计算。')

@push('vite')
    @vite('resources/js/tools/device.js')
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
        <h1 class="mt-3 text-2xl font-bold text-slate-900">设备测试与生活计算</h1>
        <p class="mt-1.5 text-sm text-slate-500">检测键鼠、麦克风、摄像头与屏幕参数，或进行日常单位与生活指标计算。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="device">设备测试</button>
                <button type="button" class="tool-tab" data-tab="unit">单位换算</button>
                <button type="button" class="tool-tab" data-tab="life">生活计算</button>
            </div>

            {{-- 设备测试 --}}
            <div data-panel="device" class="space-y-5">
                <section class="tool-card">
                    <h2 class="tool-label">键盘按键测试</h2>
                    <div id="keyboard-zone" tabindex="0"
                         class="mt-3 grid min-h-[9rem] cursor-text place-items-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-4 text-center outline-none transition focus:border-indigo-300">
                        <div>
                            <p class="text-sm text-slate-500">点击此处后按下任意按键</p>
                            <p id="key-main" class="mt-2 font-mono text-3xl font-bold text-slate-900">—</p>
                            <p id="key-detail" class="mt-1 text-xs text-slate-400">key / code / keyCode 会实时显示</p>
                        </div>
                    </div>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        <span class="text-xs text-slate-400">最近按键：</span>
                        <div id="key-history" class="flex flex-wrap gap-1.5"></div>
                        <button type="button" id="key-clear" class="tool-chip">清空记录</button>
                    </div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">鼠标按键测试</h2>
                    <div id="mouse-zone"
                         class="mt-3 grid min-h-[10rem] place-items-center rounded-xl border border-slate-200 bg-slate-50 text-center text-sm text-slate-400">
                        在此区域移动鼠标并点击任意按键
                    </div>
                    <div id="mouse-state" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">麦克风测试</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <button type="button" id="mic-start" class="tool-btn tool-btn-sm">开始检测</button>
                        <button type="button" id="mic-stop" class="tool-btn-ghost tool-btn-sm">停止</button>
                        <span class="text-xs text-slate-400">需要授权麦克风权限，音频只在本地分析，不会上传</span>
                    </div>
                    <div class="mt-3 h-3 w-full overflow-hidden rounded-full bg-slate-200">
                        <div id="mic-level" class="h-full w-0 rounded-full bg-emerald-500 transition-[width] duration-75"></div>
                    </div>
                    <div id="mic-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">摄像头测试</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <button type="button" id="camera-start" class="tool-btn tool-btn-sm">开启摄像头</button>
                        <button type="button" id="camera-stop" class="tool-btn-ghost tool-btn-sm">关闭</button>
                        <span class="text-xs text-slate-400">画面仅在浏览器本地显示，不会保存或上传</span>
                    </div>
                    <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-slate-900">
                        <video id="camera-preview" class="mx-auto max-h-[20rem] w-full object-contain" playsinline muted></video>
                    </div>
                    <div id="camera-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">屏幕测试</h2>
                        <button type="button" id="screen-run" class="tool-btn-ghost tool-btn-sm">重新检测</button>
                    </div>
                    <div id="screen-info" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4"></div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" class="tool-chip" data-screen-color="#ffffff">白色</button>
                        <button type="button" class="tool-chip" data-screen-color="#000000">黑色</button>
                        <button type="button" class="tool-chip" data-screen-color="#ff0000">红</button>
                        <button type="button" class="tool-chip" data-screen-color="#00ff00">绿</button>
                        <button type="button" class="tool-chip" data-screen-color="#0000ff">蓝</button>
                        <button type="button" class="tool-chip" data-screen-color="#7f7f7f">灰阶</button>
                        <button type="button" class="tool-chip" data-screen-color="off">关闭纯色测试</button>
                    </div>
                    <div id="screen-color" class="mt-3 hidden h-40 rounded-xl border border-slate-200"></div>
                </section>
            </div>

            {{-- 单位换算 --}}
            <div data-panel="unit" class="space-y-5">
                <section class="tool-card">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="unit-group" class="tool-label">类别</label>
                            <select id="unit-group" class="tool-select w-full"></select>
                        </div>
                        <div>
                            <label for="unit-value" class="tool-label">数值</label>
                            <input id="unit-value" class="tool-input" value="1">
                        </div>
                        <div>
                            <label for="unit-from" class="tool-label">源单位</label>
                            <select id="unit-from" class="tool-select w-full"></select>
                        </div>
                        <div>
                            <label for="unit-to" class="tool-label">目标单位</label>
                            <select id="unit-to" class="tool-select w-full"></select>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <button type="button" id="unit-run" class="tool-btn">换算</button>
                        <button type="button" class="tool-chip" id="unit-swap-units">对调单位</button>
                        <button type="button" class="tool-chip" data-copy="#unit-result-value">复制结果</button>
                    </div>

                    <div id="unit-result" class="mt-4"></div>
                    <div id="unit-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="tool-label mb-0">同类别全部单位对照</h2>
                        <button type="button" class="tool-chip" data-copy="#unit-table-output">复制</button>
                    </div>
                    <div id="unit-table" class="mt-3 overflow-x-auto"></div>
                    <pre id="unit-table-output" data-output class="tool-output mt-3 hidden"></pre>
                </section>
            </div>

            {{-- 生活计算 --}}
            <div data-panel="life" class="hidden space-y-5">
                <section class="tool-card">
                    <h2 class="tool-label">年龄计算器</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="age-birth" class="tool-label">出生日期</label>
                            <input id="age-birth" type="date" class="tool-input">
                        </div>
                        <div>
                            <label for="age-target" class="tool-label">计算日期</label>
                            <input id="age-target" type="date" class="tool-input">
                        </div>
                        <div class="flex items-end">
                            <button type="button" id="age-run" class="tool-btn">计算</button>
                        </div>
                    </div>
                    <div id="age-result" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6"></div>
                    <div id="age-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">房贷计算器</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="loan-amount" class="tool-label">贷款金额（元）</label>
                            <input id="loan-amount" type="number" min="1" class="tool-input" value="1000000">
                        </div>
                        <div>
                            <label for="loan-years" class="tool-label">贷款年限（年）</label>
                            <input id="loan-years" type="number" min="1" max="40" class="tool-input" value="30">
                        </div>
                        <div>
                            <label for="loan-rate" class="tool-label">年利率（%）</label>
                            <input id="loan-rate" type="number" step="0.01" min="0" class="tool-input" value="3.6">
                        </div>
                        <div>
                            <label for="loan-type" class="tool-label">还款方式</label>
                            <select id="loan-type" class="tool-select w-full">
                                <option value="equal-installment">等额本息</option>
                                <option value="equal-principal">等额本金</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="button" id="loan-run" class="tool-btn">计算</button>
                    </div>

                    <div id="loan-result" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6"></div>
                    <div id="loan-table" class="mt-4 overflow-x-auto"></div>
                    <div id="loan-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">BMI 计算器</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <label for="bmi-height" class="tool-label">身高（厘米）</label>
                            <input id="bmi-height" type="number" min="50" max="260" class="tool-input" value="175">
                        </div>
                        <div>
                            <label for="bmi-weight" class="tool-label">体重（千克）</label>
                            <input id="bmi-weight" type="number" min="10" max="400" step="0.1" class="tool-input" value="68">
                        </div>
                        <div class="flex items-end">
                            <button type="button" id="bmi-run" class="tool-btn">计算</button>
                        </div>
                    </div>
                    <div id="bmi-result" class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4"></div>
                    <div id="bmi-advice" class="mt-3"></div>
                    <div id="bmi-status" class="mt-3 hidden"></div>
                </section>
            </div>
        </div>
    </div>
@endsection
