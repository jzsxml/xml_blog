{{-- 博主资料卡。
     完整模式：头像 + 昵称 + 签名 + 社交图标 + 统计（用于独立展示）。
     精简模式 compact：头像 / 昵称 / 签名已在首页顶部展示，这里只留社交图标与统计，避免同一屏重复。
     $profile 由 SiteSettings::profile() 解析后台「网站配置 → 博主资料」，$stats 为系统统计。 --}}
@php
    $profile = $profile ?? ['avatar' => '', 'name' => '', 'bio' => '', 'links' => []];
    $stats = $stats ?? ['posts' => 0, 'categories' => 0, 'tags' => 0];
    $compact = $compact ?? false;
    $displayName = $profile['name'] !== '' ? $profile['name'] : ($siteName ?? config('app.name'));

    // 社交图标：手写 SVG（描边风格与站点其它图标一致），按后台填写的关键字匹配，未命中时用 link
    $icons = [
        'code' => '<path d="M9 8l-4 4 4 4"/><path d="M15 8l4 4-4 4"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'rss' => '<circle cx="6" cy="18" r="1.4"/><path d="M5 11.5a7.5 7.5 0 0 1 7.5 7.5"/><path d="M5 5.5A13.5 13.5 0 0 1 18.5 19"/>',
        'music' => '<circle cx="7" cy="18" r="2.4"/><circle cx="16" cy="16.5" r="2.4"/><path d="M9.4 18V6.2l9-2.1V16.5"/>',
        'image' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.4"/><path d="m4 17 5-5 4 4 2.5-2.5L20 17"/>',
        'chart' => '<path d="M3 20.5h18"/><path d="M6.5 20.5v-6"/><path d="M12 20.5V5"/><path d="M17.5 20.5v-9"/>',
        'chat' => '<path d="M4 5h16v10H10l-6 4V5z"/>',
        'globe' => '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17"/><path d="M12 3.5c2.4 2.6 2.4 14.4 0 17-2.4-2.6-2.4-14.4 0-17z"/>',
        'link' => '<path d="M10 13.5a4 4 0 0 0 5.7 0l2.8-2.8a4 4 0 1 0-5.7-5.7l-1 1"/><path d="M14 10.5a4 4 0 0 0-5.7 0l-2.8 2.8a4 4 0 1 0 5.7 5.7l1-1"/>',
    ];
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-6 text-center">
    @unless ($compact)
        <div class="mx-auto h-20 w-20 overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-500 shadow-sm ring-4 ring-indigo-50">
            @if ($profile['avatar'] !== '')
                <img src="{{ $profile['avatar'] }}" alt="{{ $displayName }}" width="80" height="80"
                     loading="lazy" decoding="async" class="h-full w-full object-cover">
            @else
                {{-- 未配置头像时用昵称首字占位，避免出现空洞 --}}
                <span class="grid h-full w-full place-items-center text-2xl font-bold text-white">
                    {{ mb_substr($displayName, 0, 1) }}
                </span>
            @endif
        </div>

        <h2 class="mt-4 text-base font-bold text-slate-900">{{ $displayName }}</h2>
        <span aria-hidden="true" class="mx-auto mt-2 block h-1 w-8 rounded-full bg-gradient-to-r from-indigo-500 to-violet-500"></span>

        @if ($profile['bio'] !== '')
            <p class="mt-3 text-xs leading-relaxed text-slate-500">{{ $profile['bio'] }}</p>
        @endif
    @endunless

    @if (! empty($profile['links']))
        <div class="flex flex-wrap items-center justify-center gap-2 {{ $compact ? '' : 'mt-4' }}">
            @foreach ($profile['links'] as $link)
                @php $icon = $icons[strtolower($link['icon'])] ?? $icons['link']; @endphp

                <a href="{{ $link['url'] }}" target="_blank" rel="noreferrer noopener"
                   title="{{ $link['label'] }}" aria-label="{{ $link['label'] }}"
                   class="grid h-9 w-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:-translate-y-0.5 hover:border-indigo-300 hover:text-indigo-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        {!! $icon !!}
                    </svg>
                </a>
            @endforeach
        </div>
    @endif

    <div class="mt-5 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4">
        @foreach ([
            ['label' => '文章数', 'value' => $stats['posts']],
            ['label' => '分类数', 'value' => $stats['categories']],
            ['label' => '标签数', 'value' => $stats['tags']],
        ] as $item)
            <div>
                <p class="text-lg font-semibold text-slate-900">{{ $item['value'] }}</p>
                <p class="mt-0.5 text-[11px] text-slate-400">{{ $item['label'] }}</p>
            </div>
        @endforeach
    </div>
</section>
