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

<aside class="order-last lg:order-none lg:sticky lg:top-24 lg:h-fit">
    <nav class="tool-card space-y-3 p-3">
        <a href="{{ route('tools.index') }}"
           class="tool-nav-link {{ request()->routeIs('tools.index') ? 'tool-nav-link-active' : '' }}">
            <span>全部工具</span>
            <span class="text-[11px] text-slate-400">共 {{ $toolCount }} 个</span>
        </a>

        @foreach ($toolGroups as $group => $items)
            <div class="space-y-0.5">
                <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $group }}</p>

                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}"
                       data-tool-link
                       data-tool-route="{{ $item['route'] }}"
                       data-tool-name="{{ $item['name'] }}"
                       class="tool-nav-link {{ request()->routeIs($item['route']) ? 'tool-nav-link-active' : '' }}">
                        <span>{{ $item['name'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>

    {{-- 最近使用：记录保存在浏览器本地，由 resources/js/tools/index.js 渲染 --}}
    <div data-recent-tools class="tool-card mt-3 hidden p-3">
        <div class="flex items-center justify-between gap-2 px-2 pt-0.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">最近使用</p>
            <button type="button" data-recent-clear class="text-[11px] text-slate-400 transition hover:text-rose-500">清空</button>
        </div>
        <ul data-recent-list class="mt-1.5 space-y-0.5"></ul>
    </div>
</aside>
