@extends('layouts.site')

@section('title', '数字工具')
@section('description', '在线数字工具：进制转换（支持负整数与超大整数）、IEEE 754 浮点位布局、原码反码补码、chmod 权限换算、屏幕 PPI、大小端与位运算、模幂计算、数字排序去重统计。')

@push('vite')
    @vite('resources/js/tools/number.js')
@endpush

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">数字工具</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">数字工具</h1>
        <p class="mt-1.5 text-sm text-slate-500">进制与位运算、浮点表示、权限与屏幕换算，全部在浏览器本地计算，不上传任何数据。</p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool class="space-y-5">
            <div data-tabs class="flex flex-wrap gap-1 rounded-2xl bg-slate-100 p-1">
                <button type="button" class="tool-tab tool-tab-active" data-tab="base">进制转换</button>
                <button type="button" class="tool-tab" data-tab="float">浮点与补码</button>
                <button type="button" class="tool-tab" data-tab="system">权限与屏幕</button>
                <button type="button" class="tool-tab" data-tab="bit">字节与位运算</button>
                <button type="button" class="tool-tab" data-tab="list">数字排序</button>
            </div>

            {{-- 进制转换 --}}
            <div data-panel="base" class="space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[12rem] flex-1">
                            <label for="base-value" class="tool-label">数值</label>
                            <input id="base-value" class="tool-input" value="2026" placeholder="支持负数、大整数与 0x / 0b / 0o 前缀">
                        </div>
                        <div>
                            <label for="base-from" class="tool-label">源进制</label>
                            <select id="base-from" class="tool-select"></select>
                        </div>
                        <div>
                            <label for="base-to" class="tool-label">目标进制</label>
                            <select id="base-to" class="tool-select"></select>
                        </div>
                        <button type="button" class="tool-btn-ghost" data-sample="big" data-sample-target="#base-value">示例大整数</button>
                    </div>

                    <div class="mt-4">
                        <div class="flex items-center justify-between gap-2">
                            <label class="tool-label mb-0">目标进制结果</label>
                            <button type="button" class="tool-chip" data-copy="#base-output">复制</button>
                        </div>
                        <pre id="base-output" data-output class="tool-output mt-2" style="min-height: 4.5rem"></pre>
                    </div>

                    <div id="base-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">常用进制对照</h2>
                    <div id="base-all" class="mt-3 space-y-2"></div>
                    <p class="tool-hint">大整数使用 BigInt 计算，二进制、八进制等结果不会因浮点精度丢失。</p>
                </section>
            </div>

            {{-- 浮点与补码 --}}
            <div data-panel="float" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[12rem] flex-1">
                            <label for="float-value" class="tool-label">十进制浮点数</label>
                            <input id="float-value" class="tool-input" value="0.1" placeholder="例如 0.1、-3.5、1e-3、Infinity">
                        </div>
                        <div>
                            <label for="float-bits" class="tool-label">位宽</label>
                            <select id="float-bits" class="tool-select">
                                <option value="32">32 位单精度</option>
                                <option value="64">64 位双精度</option>
                            </select>
                        </div>
                    </div>

                    <div id="float-layout" class="mt-3"></div>
                    <div class="mt-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="tool-label mb-0">位布局详情</label>
                            <button type="button" class="tool-chip" data-copy="#float-detail">复制</button>
                        </div>
                        <pre id="float-detail" data-output class="tool-output mt-2" style="min-height: 8rem"></pre>
                    </div>
                    <div id="float-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">位布局反查十进制</h2>
                    <input id="float-reverse" class="tool-input mt-2" placeholder="粘贴 0x3DCCCCCD 或 00111101110011001100110011001101">
                    <div id="float-reverse-result" class="mt-3 space-y-1.5 text-sm text-slate-600"></div>
                    <p class="tool-hint">只支持 0x 开头的十六进制或 01 组成的二进制位串，长度需与上方位宽一致。</p>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[10rem] flex-1">
                            <label for="comp-value" class="tool-label">十进制整数</label>
                            <input id="comp-value" class="tool-input" value="-42">
                        </div>
                        <div>
                            <label for="comp-bits" class="tool-label">位宽</label>
                            <select id="comp-bits" class="tool-select">
                                <option value="8">8 位</option>
                                <option value="16">16 位</option>
                                <option value="32">32 位</option>
                                <option value="64">64 位</option>
                            </select>
                        </div>
                    </div>
                    <div id="comp-result" class="mt-3 space-y-1.5 text-sm text-slate-600"></div>
                    <div id="comp-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 权限与屏幕 --}}
            <div data-panel="system" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[10rem] flex-1">
                            <label for="chmod-octal" class="tool-label">八进制权限</label>
                            <input id="chmod-octal" class="tool-input" value="755" placeholder="755、644、4755">
                        </div>
                        <div class="min-w-[10rem] flex-1">
                            <label for="chmod-symbolic" class="tool-label">符号权限（反向换算）</label>
                            <input id="chmod-symbolic" class="tool-input" value="rwxr-xr-x" placeholder="rwxr-xr-x 或 -rwxr-xr-x">
                        </div>
                    </div>

                    <div id="chmod-result" class="mt-4 space-y-2"></div>
                    <div id="chmod-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">屏幕 PPI 与点距</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="ppi-width" class="tool-label">横向像素</label>
                            <input id="ppi-width" type="number" min="1" class="tool-input" value="2560">
                        </div>
                        <div>
                            <label for="ppi-height" class="tool-label">纵向像素</label>
                            <input id="ppi-height" type="number" min="1" class="tool-input" value="1440">
                        </div>
                        <div>
                            <label for="ppi-diagonal" class="tool-label">对角线尺寸（英寸）</label>
                            <input id="ppi-diagonal" type="number" min="0.1" step="0.1" class="tool-input" value="27">
                        </div>
                    </div>

                    <div id="ppi-result" class="mt-4"></div>
                    <div id="ppi-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 字节与位运算 --}}
            <div data-panel="bit" class="hidden space-y-5">
                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[14rem] flex-1">
                            <label for="endian-value" class="tool-label">十六进制字节序列</label>
                            <input id="endian-value" class="tool-input" value="0x12345678" placeholder="0x12345678 或 12345678">
                        </div>
                        <div>
                            <label for="endian-unit" class="tool-label">分组单位</label>
                            <select id="endian-unit" class="tool-select">
                                <option value="1">按字节（1 字节）</option>
                                <option value="2">按 16 位</option>
                                <option value="4">按 32 位</option>
                                <option value="8">按 64 位</option>
                            </select>
                        </div>
                    </div>
                    <div id="endian-result" class="mt-3"></div>
                    <div id="endian-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[14rem] flex-1">
                            <label for="reverse-value" class="tool-label">二进制串</label>
                            <input id="reverse-value" class="tool-input" value="10000001">
                        </div>
                        <div>
                            <label for="reverse-bits" class="tool-label">补足位宽</label>
                            <select id="reverse-bits" class="tool-select">
                                <option value="8">8 位</option>
                                <option value="16">16 位</option>
                                <option value="32">32 位</option>
                                <option value="64">64 位</option>
                            </select>
                        </div>
                    </div>
                    <div id="reverse-result" class="mt-3"></div>
                    <div id="reverse-status" class="mt-3 hidden"></div>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">模幂计算（base ^ exponent mod modulus）</h2>
                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="pow-base" class="tool-label">底数</label>
                            <input id="pow-base" class="tool-input" value="123456789">
                        </div>
                        <div>
                            <label for="pow-exponent" class="tool-label">指数</label>
                            <input id="pow-exponent" class="tool-input" value="987654321">
                        </div>
                        <div>
                            <label for="pow-modulus" class="tool-label">模数</label>
                            <input id="pow-modulus" class="tool-input" value="1000000007">
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="tool-label mb-0">结果</label>
                            <button type="button" class="tool-chip" data-copy="#pow-output">复制</button>
                        </div>
                        <pre id="pow-output" data-output class="tool-output mt-2" style="min-height: 4rem"></pre>
                    </div>
                    <div id="pow-status" class="mt-3 hidden"></div>
                </section>
            </div>

            {{-- 数字排序 --}}
            <div data-panel="list" class="hidden space-y-5">
                <section class="tool-card">
                    <label for="list-input" class="tool-label">每行一个数字</label>
                    <textarea id="list-input" class="tool-area mt-2" style="min-height: 9rem">18
7
42
7
3.5
-2
100</textarea>

                    <div class="mt-3 flex flex-wrap gap-4 text-sm text-slate-600">
                        <label class="flex items-center gap-2"><input id="list-numeric" type="checkbox" checked class="rounded border-slate-300"> 数值大小排序</label>
                        <label class="flex items-center gap-2"><input id="list-desc" type="checkbox" class="rounded border-slate-300"> 降序</label>
                        <label class="flex items-center gap-2"><input id="list-unique" type="checkbox" class="rounded border-slate-300"> 去重</label>
                        <label class="flex items-center gap-2"><input id="list-trim" type="checkbox" checked class="rounded border-slate-300"> 忽略空行与首尾空白</label>
                    </div>
                </section>

                <section class="tool-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="tool-label mb-0">排序结果</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="tool-chip" data-copy="#list-output">复制</button>
                            <button type="button" class="tool-chip" data-download="#list-output" data-filename="numbers.txt">下载</button>
                        </div>
                    </div>
                    <pre id="list-output" data-output class="tool-output mt-2" style="min-height: 9rem"></pre>
                </section>

                <section class="tool-card">
                    <h2 class="tool-label">统计</h2>
                    <div id="list-stats" class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-6"></div>
                    <div id="list-status" class="mt-3 hidden"></div>
                </section>
            </div>
        </div>
    </div>
@endsection
