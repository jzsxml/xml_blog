@php
    // 分类与标题统一来自 config/tools.php，避免与工具首页各维护一份
    $catalog = config('tools.catalog');
    $toolGroups = collect(config('tools.groups'))
        ->map(fn (array $routes) => array_map(
            fn (string $route) => [
                'route' => $route,
                'name' => $catalog[$route]['nav'] ?? $catalog[$route]['name'] ?? $route,
            ],
            $routes,
        ))
        ->all();
    $toolCount = count($catalog);
@endphp

@push('vite')
    @vite('resources/js/tools/index.js')
@endpush

{{--
    顶部工具导航：横向分类条 + 下拉面板（仿 xantool 的分类导航）。

    交互由 resources/js/tools/index.js 的 initToolNav() 驱动：
    桌面端悬停展开、移开延迟收起，触屏点击展开，点击空白处或 Esc 关闭。
    面板在移动端为静态展开（占满宽度），lg 以上才浮层显示。
--}}
<nav class="tool-nav-bar mb-4" data-tool-nav aria-label="工具分类导航">
    <div class="tool-nav-track">
        <a href="{{ route('tools.index') }}"
           class="tool-nav-item {{ request()->routeIs('tools.index') ? 'tool-nav-item-active' : '' }}">
            <span>全部工具</span>
            <span class="text-[11px] text-slate-400">{{ $toolCount }}</span>
        </a>

        @foreach ($toolGroups as $group => $items)
            @php
                // 当前工具落在哪个分类下：用于整组高亮，让用户知道自己在哪
                $groupActive = collect($items)->contains(
                    fn (array $item) => request()->routeIs($item['route'])
                );
            @endphp

            <div class="tool-nav-group" data-nav-group>
                <button type="button"
                        class="tool-nav-item {{ $groupActive ? 'tool-nav-item-active' : '' }}"
                        data-nav-toggle
                        aria-expanded="false"
                        aria-haspopup="true">
                    <span>{{ $group }}</span>
                    <svg class="tool-nav-caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd"
                              d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z"
                              clip-rule="evenodd" />
                    </svg>
                </button>

                <div class="tool-nav-panel">
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            <li>
                                <a href="{{ route($item['route']) }}"
                                   data-tool-link
                                   data-tool-route="{{ $item['route'] }}"
                                   data-tool-name="{{ $item['name'] }}"
                                   class="tool-nav-link {{ request()->routeIs($item['route']) ? 'tool-nav-link-active' : '' }}">
                                    <span class="truncate">{{ $item['name'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endforeach

        {{-- 最近使用：记录保存在浏览器本地，由 resources/js/tools/index.js 渲染 --}}
        <div class="tool-nav-group hidden" data-nav-group data-recent-tools>
            <button type="button" class="tool-nav-item" data-nav-toggle aria-expanded="false" aria-haspopup="true">
                <span>最近使用</span>
                <svg class="tool-nav-caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd"
                          d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z"
                          clip-rule="evenodd" />
                </svg>
            </button>

            <div class="tool-nav-panel">
                <div class="flex items-center justify-between gap-2 px-3 pb-1.5 pt-0.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">最近使用</p>
                    <button type="button" data-recent-clear
                            class="text-[11px] text-slate-400 transition hover:text-rose-500">清空</button>
                </div>
                <ul data-recent-list class="space-y-0.5"></ul>
            </div>
        </div>
    </div>
</nav>

{{-- 问题反馈：跟随导航一起出现在每个工具页，工具名由当页路由自动识别 --}}
@include('tools.partials.feedback')
