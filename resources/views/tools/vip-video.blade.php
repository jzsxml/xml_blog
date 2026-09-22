@extends('layouts.site')

@section('title', 'VIP 视频解析')
@section('description', '在线 VIP 视频解析工具：粘贴腾讯、爱奇艺、优酷、芒果等平台的播放地址，选择解析接口后即可在页面内直接播放，解析接口由站长在后台自定义。')

@push('vite')
    @vite('resources/js/tools/vip-video.js')
@endpush

@php
    use App\Services\SiteSettings;

    $interfaces = SiteSettings::vipVideoInterfaces();
    $tip = trim((string) SiteSettings::get('vip_video_tip'));
@endphp

@section('content')
    <header class="mb-6">
        <nav class="flex items-center gap-2 text-sm text-slate-400">
            <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
            <span>/</span>
            <a href="{{ route('tools.index') }}" class="hover:text-indigo-600">在线工具</a>
            <span>/</span>
            <span class="text-slate-500">VIP 视频解析</span>
        </nav>
        <h1 class="mt-3 text-2xl font-bold text-slate-900">VIP 视频解析</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            粘贴需要解析的播放地址，选择接口后点击「解析视频」，即可在上方播放器中直接观看。
        </p>
    </header>

    <div class="grid gap-6 lg:grid-cols-[15rem_minmax(0,1fr)]">
        @include('tools.partials.nav')

        <div data-tool
             data-endpoint="{{ route('api.tools.vip-video') }}"
             class="space-y-5">
            @if ($tip !== '')
                <p class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-700">
                    {{ $tip }}
                </p>
            @endif

            {{-- 播放器：解析结果载入这里的 iframe --}}
            <section class="tool-card">
                <div class="relative aspect-video w-full overflow-hidden rounded-xl bg-slate-900">
                    <iframe data-vip-frame
                            title="VIP 视频播放器"
                            class="h-full w-full"
                            src="about:blank"
                            allowfullscreen
                            allow="autoplay; fullscreen; encrypted-media; picture-in-picture"
                            referrerpolicy="no-referrer"></iframe>

                    <div data-vip-placeholder class="pointer-events-none absolute inset-0 grid place-items-center px-6 text-center">
                        <div>
                            <p class="text-sm text-slate-300">解析成功后在这里播放</p>
                            <p class="mt-1.5 text-xs text-slate-500">在下方选择接口、粘贴播放地址，然后点击「解析视频」。</p>
                        </div>
                    </div>
                </div>

                <p class="tool-hint">
                    播放器直接加载所选解析接口返回的地址；若某个接口无画面或提示失败，切换其它接口重新解析即可。
                </p>
            </section>

            {{-- 接口与播放地址 --}}
            <section class="tool-card">
                @if ($interfaces === [])
                    <p class="rounded-xl border border-dashed border-amber-300 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-700">
                        还没有配置解析接口，前台无法使用。请到后台「网站配置 → VIP 视频解析」的「解析接口列表」中按
                        <code class="rounded bg-slate-100 px-1 py-0.5 text-xs">接口名称|地址前缀</code> 每行一个添加。
                    </p>
                @else
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="vip-interface" class="tool-label">选择接口</label>
                            <select id="vip-interface" data-vip-interface class="tool-select w-full">
                                @foreach ($interfaces as $index => $interface)
                                    <option value="{{ $interface['prefix'] }}">{{ $interface['name'] }}</option>
                                @endforeach
                            </select>
                            <p class="tool-hint">接口由站长在后台维护，切换后重新点击「解析视频」生效。</p>
                        </div>

                        <div>
                            <label for="vip-url" class="tool-label">播放地址</label>
                            <input id="vip-url" data-vip-url type="text" autocomplete="off" spellcheck="false"
                                   class="tool-input font-mono text-xs"
                                   placeholder="粘贴腾讯 / 爱奇艺 / 优酷 / 芒果等播放页地址">
                            <p class="tool-hint">不带 <code class="rounded bg-slate-100 px-1 py-0.5 text-[11px]">http://</code> 的地址会自动补全为 https。</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="button" data-vip-run class="tool-btn">解析视频</button>
                        <button type="button" data-vip-reset class="tool-btn-ghost">重置</button>

                        <div class="ml-auto flex flex-wrap items-center gap-2">
                            <button type="button" data-vip-copy class="tool-chip opacity-50" disabled>复制解析地址</button>
                            <a data-vip-open href="#" target="_blank" rel="noreferrer noopener"
                               aria-disabled="true"
                               class="tool-chip pointer-events-none opacity-50">新窗口打开</a>
                        </div>
                    </div>

                    <p data-vip-status class="mt-3 hidden"></p>
                    <p data-vip-target class="tool-hint break-all"></p>
                @endif
            </section>

            {{-- 说明 --}}
            <section class="tool-card space-y-2 text-sm leading-relaxed text-slate-500">
                <h2 class="text-base font-semibold text-slate-900">实现说明</h2>
                <p>
                    · 接口列表保存在后台「网站配置 → VIP 视频解析」，前台只读取展示；解析时由服务端把
                    <strong>播放地址拼接到所选接口的地址前缀后面</strong>，再把拼接结果交给上方 iframe 播放。
                </p>
                <p>
                    · 前端 <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">resources/js/tools/vip-video.js</code>
                    调用
                    <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">POST {{ route('api.tools.vip-video') }}</code>，
                    服务端只做参数校验、地址拼接与记录写入，不代理任何视频流量。
                </p>
                <p>
                    · 每次解析都会写入后台「工具记录」（类型为「VIP 视频解析」），包含所选接口、原始播放地址与拼接后的地址，
                    可在后台按工具筛选查看。
                </p>
                <p>
                    · <strong>合规提示：</strong>解析接口均为第三方提供，其可用性与内容来源不由本站控制；
                    本工具仅供个人学习与技术研究，请勿用于商业用途，也请勿传播侵权内容。
                </p>
            </section>
        </div>
    </div>
@endsection
