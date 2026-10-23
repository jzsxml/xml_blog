@props([
    'line1' => '仅供学习测试',
    'line2' => '禁止商用 · 请勿传播',
    'line3' => 'apixml.top',
])

@php
    // 整屏平铺水印：只用一个固定层，文字用 SVG 平铺背景实现，
    // 避免生成几十个 DOM 节点拖慢长列表页面的滚动。
    $svg = sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="180">'
        // slate-300 的浅灰 + 更低透明度：只做提示，不抢正文
        .'<g transform="rotate(-22 150 90)" fill="#cbd5e1" font-family="-apple-system,BlinkMacSystemFont,Segoe UI,sans-serif">'
        .'<text x="150" y="76" text-anchor="middle" font-size="17" font-weight="600" opacity="0.2">%s</text>'
        .'<text x="150" y="99" text-anchor="middle" font-size="12" opacity="0.15">%s</text>'
        .'<text x="150" y="119" text-anchor="middle" font-size="10" letter-spacing="2" opacity="0.12">%s</text>'
        .'</g></svg>',
        e($line1),
        e($line2),
        e($line3),
    );

    $tile = 'data:image/svg+xml;charset=utf-8,'.rawurlencode($svg);
@endphp

{{-- pointer-events-none：水印只做提示，绝不拦截点击、选择与滚动 --}}
<div aria-hidden="true"
     data-tool-watermark
     class="pointer-events-none fixed inset-0 z-30 select-none"
     style="background-image: url('{{ $tile }}'); background-repeat: repeat; background-size: 300px 180px;"></div>
