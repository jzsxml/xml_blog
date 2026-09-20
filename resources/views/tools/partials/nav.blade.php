@php
    $toolGroups = [
        '开发工具' => [
            ['route' => 'tools.json', 'name' => 'JSON 格式化转换'],
            ['route' => 'tools.code', 'name' => '代码压缩格式化'],
            ['route' => 'tools.crypto', 'name' => '加密与编码'],
            ['route' => 'tools.markup', 'name' => 'JS / HTML 转换'],
        ],
        '中文处理' => [
            ['route' => 'tools.pinyin', 'name' => '汉字转拼音'],
            ['route' => 'tools.chinese', 'name' => '简繁转换'],
            ['route' => 'tools.rmb', 'name' => '金额大写'],
            ['route' => 'tools.case', 'name' => '大小写 / 全角半角'],
            ['route' => 'tools.text', 'name' => '文本处理'],
        ],
        '实用工具' => [
            ['route' => 'tools.qrcode', 'name' => '二维码生成解析'],
            ['route' => 'tools.generate', 'name' => '生成与转换'],
            ['route' => 'tools.ip', 'name' => 'IP 地址查询'],
            ['route' => 'tools.video', 'name' => 'B 站视频解析'],
            ['route' => 'tools.short-video', 'name' => '短视频去水印'],
        ],
    ];
@endphp

<aside class="lg:sticky lg:top-24 lg:h-fit">
    <nav class="tool-card space-y-3 p-3">
        <a href="{{ route('tools.index') }}"
           class="tool-nav-link {{ request()->routeIs('tools.index') ? 'tool-nav-link-active' : '' }}">
            <span>全部工具</span>
            <span class="text-[11px] text-slate-400">共 14 个</span>
        </a>

        @foreach ($toolGroups as $group => $items)
            <div class="space-y-0.5">
                <p class="px-3 pb-1 pt-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $group }}</p>

                @foreach ($items as $item)
                    <a href="{{ route($item['route']) }}"
                       class="tool-nav-link {{ request()->routeIs($item['route']) ? 'tool-nav-link-active' : '' }}">
                        <span>{{ $item['name'] }}</span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
</aside>
