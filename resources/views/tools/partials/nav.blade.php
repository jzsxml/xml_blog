@php
    $toolNav = [
        ['route' => 'tools.json', 'name' => 'JSON 工具', 'tag' => '格式化 / 转换'],
        ['route' => 'tools.qrcode', 'name' => '二维码工具', 'tag' => '生成 / 解析'],
        ['route' => 'tools.code', 'name' => '代码工具', 'tag' => '压缩 / 格式化'],
        ['route' => 'tools.crypto', 'name' => '加密与编码', 'tag' => '哈希 / AES'],
        ['route' => 'tools.text', 'name' => '文本处理', 'tag' => '去重 / 统计'],
        ['route' => 'tools.generate', 'name' => '生成与转换', 'tag' => 'UUID / 单位'],
    ];
@endphp

<aside class="lg:sticky lg:top-24 lg:h-fit">
    <nav class="tool-card space-y-0.5 p-3">
        <a href="{{ route('tools.index') }}"
           class="tool-nav-link {{ request()->routeIs('tools.index') ? 'tool-nav-link-active' : '' }}">
            <span>全部工具</span>
        </a>

        @foreach ($toolNav as $item)
            <a href="{{ route($item['route']) }}"
               class="tool-nav-link {{ request()->routeIs($item['route']) ? 'tool-nav-link-active' : '' }}">
                <span>{{ $item['name'] }}</span>
                <span class="text-[11px] text-slate-400">{{ $item['tag'] }}</span>
            </a>
        @endforeach
    </nav>
</aside>
