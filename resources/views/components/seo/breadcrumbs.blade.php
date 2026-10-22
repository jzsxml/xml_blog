{{--
    面包屑：可见导航 + BreadcrumbList 结构化数据（一次写完，避免每页各写一份还漏掉 schema）。
    用法：<x-seo.breadcrumbs :items="[['name' => '首页', 'url' => route('home')], ['name' => $post->title]]" />
    最后一项不传 url，会渲染成当前页并带上 aria-current。
--}}
@props(['items' => []])

@php
    $crumbs = collect($items)
        ->filter(fn ($item): bool => filled($item['name'] ?? null))
        ->values();
@endphp

@if ($crumbs->isNotEmpty())
    <nav aria-label="面包屑" {{ $attributes->merge(['class' => 'mb-4']) }}>
        <ol class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-slate-400">
            @foreach ($crumbs as $crumb)
                <li class="flex items-center gap-2">
                    @if (! $loop->last && filled($crumb['url'] ?? null))
                        <a href="{{ $crumb['url'] }}" class="transition hover:text-indigo-600">{{ $crumb['name'] }}</a>
                        <span aria-hidden="true" class="text-slate-300">/</span>
                    @else
                        <span @class(['text-slate-500', 'truncate max-w-[18rem]' => $loop->last])
                              @if ($loop->last) aria-current="page" @endif>{{ $crumb['name'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>

    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $crumbs->map(fn (array $crumb, int $index): array => array_filter([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'] ?? null,
            ], fn ($value): bool => $value !== null))->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
    </script>
@endif
