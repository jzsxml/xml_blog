<!DOCTYPE html>
<html lang="zh-CN">
@php
    // SEO：页面自身设置的标题/描述优先，其余回落到后台「网站配置」里的站点级设置
    $documentTitle = \App\Services\SiteSettings::pageTitle($__env->yieldContent('title'));
    $documentDescription = \App\Services\SiteSettings::description($__env->yieldContent('description'));
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="baidu-site-verification" content="codeva-QxgD9it1BO" />
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#4f46e5" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#0f172a" media="(prefers-color-scheme: dark)">
    <title>{{ $documentTitle }}</title>
    <meta name="description" content="{{ $documentDescription }}">
    @if ($site['keywords'] !== '')
        <meta name="keywords" content="{{ $site['keywords'] }}">
    @endif
    @php
        // 筛选与搜索（?q= / ?type= / ?tag= / ?sort=）是同一批内容的不同切片：
        // 统一 noindex,follow，并把 canonical 指回不带参数的地址，避免重复收录。
        $hasFilter = collect(['q', 'type', 'tag', 'sort', 'keyword'])
            ->contains(fn (string $key): bool => filled(request()->query($key)));

        // 分页保留页码（各页内容不同），其余查询参数一律不进 canonical
        $canonicalBase = url()->current();
        $canonicalPage = (int) request()->query('page');
        $canonicalUrl = $canonicalBase;

        if ($canonicalPage > 1) {
            // 首页 url()->current() 不带路径，补一个斜杠再拼页码
            $base = parse_url($canonicalBase, PHP_URL_PATH)
                ? $canonicalBase
                : rtrim($canonicalBase, '/').'/';

            $canonicalUrl = $base.'?page='.$canonicalPage;
        }

        $robots = ! $site['robots_index']
            ? 'noindex,nofollow'
            : ($hasFilter ? 'noindex,follow' : 'index,follow');
    @endphp
    <meta name="robots" content="{{ $robots }}">
    @foreach ([
        'google-site-verification' => 'seo_verification_google',
        'baidu-site-verification' => 'seo_verification_baidu',
    ] as $metaName => $settingKey)
        @php $verification = trim((string) \App\Services\SiteSettings::get($settingKey)); @endphp
        @if ($verification !== '')
            <meta name="{{ $metaName }}" content="{{ $verification }}">
        @endif
    @endforeach
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" type="application/atom+xml" title="{{ $site['name'] }} 订阅" href="{{ route('feed') }}">
    @include('partials.favicon')

    @php
        $schemaPost = $seoPost ?? null;
        $isArticle = $schemaPost instanceof \App\Models\Post;

        // 文章页优先用本地封面（public/images/posts），其他页面回落到站点默认分享图
        $ogImage = $isArticle && $schemaPost->coverUrl()
            ? $schemaPost->coverUrl()
            : asset('images/og.jpg');

        if (! \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://'])) {
            $ogImage = url($ogImage);
        }

        // 尺寸写进 og 标签，微信 / Twitter 抓取时能直接按比例裁切，不用等下载完
        $ogImageWidth = $isArticle ? 1200 : 1200;
        $ogImageHeight = $isArticle ? 675 : 630;
    @endphp

    {{-- 社交分享（微信 / QQ / Twitter 等卡片） --}}
    <meta property="og:site_name" content="{{ $site['name'] }}">
    <meta property="og:locale" content="zh_CN">
    <meta property="og:type" content="{{ $isArticle ? 'article' : 'website' }}">
    <meta property="og:title" content="{{ $documentTitle }}">
    <meta property="og:description" content="{{ $documentDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:width" content="{{ $ogImageWidth }}">
    <meta property="og:image:height" content="{{ $ogImageHeight }}">
    <meta property="og:image:alt" content="{{ $documentTitle }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $documentTitle }}">
    <meta name="twitter:description" content="{{ $documentDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    @if ($isArticle)
        {{-- 文章页专属：让平台知道发布时间、所属栏目与标签 --}}
        @if ($schemaPost->published_at)
            <meta property="article:published_time" content="{{ $schemaPost->published_at->toIso8601String() }}">
        @endif
        <meta property="article:modified_time" content="{{ $schemaPost->updated_at?->toIso8601String() }}">
        @if ($schemaPost->category)
            <meta property="article:section" content="{{ $schemaPost->category->name }}">
        @endif
        @foreach ($schemaPost->tags as $tag)
            <meta property="article:tag" content="{{ $tag->name }}">
        @endforeach

        {{-- 封面是文章页的 LCP 元素，提前拉起来，别等 CSS 解析完才发现 --}}
        <link rel="preload" as="image" href="{{ $ogImage }}" fetchpriority="high">
    @endif

    @if ($isArticle)
        {{-- 结构化数据：帮助搜索引擎识别文章标题、摘要、发布时间、作者与所属栏目 --}}
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'BlogPosting',
                '@id' => $canonicalUrl.'#article',
                'headline' => $schemaPost->title,
                'description' => $schemaPost->excerpt ?: $documentDescription,
                'url' => $canonicalUrl,
                'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
                'datePublished' => $schemaPost->published_at?->toIso8601String(),
                'dateModified' => $schemaPost->updated_at?->toIso8601String(),
                'image' => [$ogImage],
                'inLanguage' => 'zh-CN',
                'keywords' => $schemaPost->tags->pluck('name')->implode(','),
                'articleSection' => $schemaPost->category?->name,
                'author' => [
                    '@type' => 'Person',
                    'name' => $schemaPost->author?->name ?: $site['name'],
                    'url' => url('/about'),
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => $site['name'],
                    'url' => url('/'),
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => url('/icon-512.png'),
                        'width' => 512,
                        'height' => 512,
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
    @elseif (request()->routeIs('home'))
        {{-- 首页输出 WebSite，告诉搜索引擎站名与站内搜索入口 --}}
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => $site['name'],
                'alternateName' => $site['slogan'] ?: $site['name'],
                'url' => url('/'),
                'inLanguage' => 'zh-CN',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('posts.index').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
    @endif

    {{-- 皮肤（白天 / 黑夜）：先于样式应用，避免黑夜模式下闪一下白底 --}}
    <script>
        (function () {
            try {
                if (localStorage.getItem('theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (error) {
                /* 隐私模式下读取失败时按白天处理 */
            }

            try {
                var postListView = localStorage.getItem('blog.postListView');

                if (postListView === 'grid' || postListView === 'list') {
                    document.documentElement.dataset.postListView = postListView;
                }
            } catch (error) {
                /* 忽略 */
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('vite')
    @stack('head')

    {{--
        百度统计：延后到「首次交互」或「浏览器空闲」时再插入 hm.js。
        原来在解析期同步插脚本，控制台会留下 PendingScript 与 unload 相关的告警；
        这样改既不影响 PV（不交互也会在空闲后加载），统计脚本挂了也不影响页面。
        _hmt 队列先建好，后续任何 _hmt.push 调用都不会丢。
    --}}
    <script>
        window._hmt = window._hmt || [];

        (function () {
            var loaded = false;

            function load() {
                if (loaded) {
                    return;
                }

                loaded = true;

                var script = document.createElement('script');
                script.async = true;
                script.src = 'https://hm.baidu.com/hm.js?a398c455bb3748be780f069d55ff7015';
                script.onerror = function () {
                    window.console && window.console.warn('[analytics] 百度统计脚本加载失败');
                };

                (document.head || document.documentElement).appendChild(script);
            }

            ['pointerdown', 'keydown', 'touchstart', 'scroll'].forEach(function (name) {
                window.addEventListener(name, load, { once: true, passive: true });
            });

            if ('requestIdleCallback' in window) {
                window.requestIdleCallback(load, { timeout: 3000 });
            } else {
                window.setTimeout(load, 2500);
            }
        })();
    </script>

</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-700 antialiased">
<a href="#main-content"
   class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-indigo-600 focus:shadow-lg focus:ring-2 focus:ring-indigo-200">
    跳到正文
</a>
{{-- 页面容器：站内切换只替换这一块；播放器在容器之外，因此音频不会中断 --}}
<div id="page-shell" class="flex min-h-screen flex-col">
<header class="sticky top-0 z-30 border-b border-slate-200 glass backdrop-blur">
    <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-4">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold text-slate-900">
            @if ($site['logo'] !== '')
                <img src="{{ $site['logo'] }}" alt="{{ $site['name'] }}" width="36" height="36"
                     decoding="async" class="h-9 w-auto max-w-[9rem] object-contain">
            @else
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-sm font-bold text-white">
                    {{ mb_substr($site['name'], 0, 1) }}
                </span>
            @endif
            {{ $site['name'] }}
        </a>

        @php
            // 当前单页别名，用于导航高亮（/about 指向别名为 about 的单页）
            $currentPageSlug = request()->routeIs('pages.show')
                ? request()->route('page')?->slug
                : (request()->routeIs('about') ? 'about' : null);

            // 「在线工具」三级导航：导航项 → 工具分类 → 具体工具（工具可直接点击进入）。
            // 分类与名称仍取自 config/tools.php 的单一数据源，这里不另维护一份。
            $toolCatalog = config('tools.catalog');
            $toolMega = [];
            $toolGroupIndex = 0;

            foreach (config('tools.groups') as $groupName => $routes) {
                $toolGroupIndex++;

                $toolMega[] = [
                    // 分类标题跳到工具首页对应的分组锚点（/tools#tool-group-N）
                    'label' => $groupName,
                    'url' => route('tools.index').'#tool-group-'.$toolGroupIndex,
                    'items' => array_map(fn (string $route) => [
                        'url' => route($route),
                        'label' => $toolCatalog[$route]['nav'] ?? $toolCatalog[$route]['name'] ?? $route,
                        'active' => request()->routeIs($route),
                    ], $routes),
                ];
            }

            // 「文章」二级：后台「分类管理」维护的顶级分类，数量含子分类，点击进入分类文章列表
            $currentCategorySlug = request()->routeIs('categories.show')
                ? request()->route('category')?->slug
                : null;
            $articleLinks = collect($navData['categories'] ?? [])
                ->map(fn (array $category) => [
                    'url' => route('categories.show', $category['slug']),
                    'label' => $category['name'],
                    'active' => $currentCategorySlug === $category['slug'],
                    'meta' => $category['posts'] > 0 ? $category['posts'] : null,
                ])
                ->all();

            // 「热榜」二级：已启用平台，取自 AppServiceProvider 里缓存好的导航数据
            // （缓存随后台增删平台自动失效，这里不再重复查库）
            $currentHotSlug = request()->routeIs('hot.show') ? request()->route('hotPlatform')?->slug : null;
            $hotLinks = collect($navData['hot_platforms'] ?? [])
                ->map(fn (array $platform) => [
                    'url' => route('hot.show', $platform['slug']),
                    'label' => $platform['name'],
                    'active' => $currentHotSlug === $platform['slug'],
                    'meta' => $platform['items_count'],
                ])
                ->all();

            // 「资源下载」二级：列出全部资源类型，数量缓存 10 分钟（避免每页全表统计），
            // 该类型还没有资源时不显示数量，避免满屏的 0。
            $resourceTypeCounts = \Illuminate\Support\Facades\Cache::remember(
                'nav.resource-type-counts',
                now()->addMinutes(10),
                fn () => \App\Models\Resource::typeCounts(),
            );
            $resourceLinks = [];

            foreach (\App\Models\Resource::TYPE_GROUPS as $typeKey => $typeLabel) {
                $typeCount = (int) ($resourceTypeCounts[$typeKey] ?? 0);

                $resourceLinks[] = [
                    'url' => route('resources.index', ['type' => $typeKey]),
                    'label' => $typeLabel,
                    'active' => request()->routeIs('resources.index') && request()->query('type') === $typeKey,
                    'meta' => $typeCount > 0 ? $typeCount : null,
                ];
            }

            // 导航项集中定义：桌面端与移动端菜单共用，避免两处维护。
            // 带 mega / children 的项会渲染出二级（mega 为三级）：桌面端浮层、窄屏折成手风琴。
            $navItems = [
                ['url' => route('home'), 'label' => '首页', 'active' => request()->routeIs('home')],
                [
                    'url' => route('posts.index'),
                    'label' => '文章',
                    'active' => request()->routeIs('posts.index', 'posts.show', 'categories.*', 'tags.*'),
                    'children' => $articleLinks ?: null,
                    'more_label' => '查看全部文章',
                ],
                [
                    'url' => route('tools.index'),
                    'label' => '在线工具',
                    'active' => request()->routeIs('tools.*'),
                    'mega' => $toolMega,
                    'more_label' => '查看全部工具（'.count($toolCatalog).' 个）',
                ],
                [
                    'url' => route('resources.index'),
                    'label' => '资源下载',
                    'active' => request()->routeIs('resources.*'),
                    'children' => $resourceLinks ?: null,
                    'more_label' => '查看全部资源',
                ],
                ['url' => route('bookmarks.index'), 'label' => '收藏夹', 'active' => request()->routeIs('bookmarks.*')],
                [
                    'url' => route('hot.index'),
                    'label' => '热榜',
                    'active' => request()->routeIs('hot.*'),
                    'children' => $hotLinks ?: null,
                    'more_label' => '查看全部榜单',
                ],
                ['url' => route('music.index'), 'label' => '音乐盒', 'active' => request()->routeIs('music.*')],
            ];

            // 导航中的单页由后台「单页管理」维护（数据同样来自缓存好的导航数据）
            foreach ($navData['pages'] ?? [] as $navPage) {
                $navItems[] = [
                    'url' => route('pages.show', $navPage['slug']),
                    'label' => $navPage['title'],
                    'active' => $currentPageSlug === $navPage['slug'],
                ];
            }
        @endphp

        {{-- 桌面端导航：窄屏隐藏，改由右侧「菜单」按钮展开。
             带二级的栏目渲染成浮层下拉；「在线工具」是分类 + 工具的三级面板。
             展开 / 收起逻辑见 resources/js/app.js 的 initSiteNav()。 --}}
        <nav class="hidden items-center gap-1 text-sm font-medium lg:flex">
            @foreach ($navItems as $item)
                @php $hasChildren = ! empty($item['mega']) || ! empty($item['children']); @endphp

                @if (! $hasChildren)
                    <a href="{{ $item['url'] }}"
                       class="rounded-lg px-3 py-2 transition hover:bg-slate-100 {{ $item['active'] ? 'text-indigo-600' : 'text-slate-600' }}">
                        {{ $item['label'] }}
                    </a>
                @else
                    <div class="site-nav-dropdown" data-nav-dropdown>
                        <a href="{{ $item['url'] }}"
                           data-nav-dropdown-toggle
                           aria-expanded="false"
                           aria-haspopup="true"
                           class="site-nav-trigger {{ $item['active'] ? 'text-indigo-600' : 'text-slate-600' }}">
                            {{ $item['label'] }}
                            <svg class="site-nav-caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd"
                                      d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z"
                                      clip-rule="evenodd" />
                            </svg>
                        </a>

                        <div class="site-nav-panel">
                            @if (! empty($item['mega']))
                                {{-- 在线工具：每个分类一列，列内是该分类下的工具（可直接点进） --}}
                                <div class="site-nav-mega">
                                    @foreach ($item['mega'] as $group)
                                        <div class="site-nav-mega-group">
                                            <a href="{{ $group['url'] }}" class="site-nav-mega-title">{{ $group['label'] }}</a>

                                            <ul>
                                                @foreach ($group['items'] as $child)
                                                    <li>
                                                        <a href="{{ $child['url'] }}"
                                                           class="site-nav-panel-link {{ $child['active'] ? 'is-active' : '' }}">
                                                            <span class="min-w-0 truncate">{{ $child['label'] }}</span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <ul class="site-nav-list {{ count($item['children']) > 6 ? 'is-columns' : '' }}">
                                    @foreach ($item['children'] as $child)
                                        <li>
                                            <a href="{{ $child['url'] }}"
                                               class="site-nav-panel-link {{ $child['active'] ? 'is-active' : '' }}">
                                                <span class="min-w-0 truncate">{{ $child['label'] }}</span>

                                                @if (! empty($child['meta']))
                                                    <span class="site-nav-meta">{{ $child['meta'] }}</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if (! empty($item['more_label']))
                                <a href="{{ $item['url'] }}" class="site-nav-more">
                                    {{ $item['more_label'] }}
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd"
                                              d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z"
                                              clip-rule="evenodd" />
                                    </svg>
                                </a>
                            @endif
                        </div>
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="flex shrink-0 items-center gap-2">
            {{-- 皮肤切换：白天 / 黑夜（图标与提示由 app.js 同步） --}}
            <button type="button"
                    data-theme-toggle
                    aria-label="切换到黑夜模式"
                    title="切换到黑夜模式"
                    class="grid h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600">
                <svg data-theme-icon="dark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <svg data-theme-icon="light" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"></circle>
                    <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path>
                </svg>
            </button>

            {{-- 窄屏菜单开关：点击展开全部栏目（图标状态由 app.js 切换）。
                 属性名带 site 前缀，与工具页分类导航的 data-nav-toggle 区分开，
                 否则在工具页点分类会连带把整个站点菜单一起展开。 --}}
            <button type="button"
                    data-site-nav-toggle
                    aria-expanded="false"
                    aria-controls="site-nav-menu"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600 lg:hidden">
                <svg data-nav-icon="open" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg data-nav-icon="close" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18"/>
                </svg>
                菜单
            </button>
        </div>
    </div>

    {{-- 窄屏展开菜单：与桌面端同一份分类数据，折成手风琴（栏目 → 分类 → 工具）。
         用原生 <details> 实现，无需额外脚本；当前所在栏目默认展开，与跳转后的高亮保持一致。 --}}
    <div id="site-nav-menu" data-nav-menu class="hidden border-t border-slate-200 bg-white lg:hidden">
        <nav class="mx-auto flex w-full max-w-6xl flex-col gap-0.5 px-4 py-3 text-sm font-medium">
            @foreach ($navItems as $item)
                @php $hasChildren = ! empty($item['mega']) || ! empty($item['children']); @endphp

                @if (! $hasChildren)
                    <a href="{{ $item['url'] }}"
                       class="site-nav-mobile-link {{ $item['active'] ? 'is-active' : '' }}">
                        {{ $item['label'] }}
                    </a>
                @else
                    <details class="site-nav-mobile-group" @if ($item['active']) open @endif>
                        <summary class="site-nav-mobile-summary {{ $item['active'] ? 'is-active' : '' }}">
                            <span>{{ $item['label'] }}</span>
                            <svg class="site-nav-caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd"
                                      d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z"
                                      clip-rule="evenodd" />
                            </svg>
                        </summary>

                        <div class="site-nav-mobile-body">
                            @if (! empty($item['mega']))
                                {{-- 窄屏不再把三十多个工具全铺开（「在线工具」默认还处于展开态，一屏根本放不下）：
                                     分类压成一行小标签，点进去落到工具首页的对应分组锚点，
                                     具体工具在那里还有搜索框与分类导航可用。 --}}
                                <div class="site-nav-mobile-chips">
                                    @foreach ($item['mega'] as $group)
                                        @php
                                            // 正停在这个分类下的某个工具上时，把对应标签标出来
                                            $groupActive = collect($group['items'])
                                                ->contains(fn (array $child) => $child['active']);
                                        @endphp

                                        <a href="{{ $group['url'] }}"
                                           class="site-nav-mobile-chip {{ $groupActive ? 'is-active' : '' }}">
                                            {{ $group['label'] }}
                                            <span class="site-nav-chip-count">{{ count($group['items']) }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                @foreach ($item['children'] as $child)
                                    <a href="{{ $child['url'] }}"
                                       class="site-nav-mobile-link {{ $child['active'] ? 'is-active' : '' }}">
                                        <span class="min-w-0 truncate">{{ $child['label'] }}</span>

                                        @if (! empty($child['meta']))
                                            <span class="site-nav-meta">{{ $child['meta'] }}</span>
                                        @endif
                                    </a>
                                @endforeach
                            @endif

                            @if (! empty($item['more_label']))
                                <a href="{{ $item['url'] }}" class="site-nav-mobile-all">{{ $item['more_label'] }} →</a>
                            @endif
                        </div>
                    </details>
                @endif
            @endforeach
        </nav>
    </div>
</header>

<main id="main-content" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-10 outline-none">
    {{-- 区块插槽：内容由后台「区块管理」维护（广告代码、公告等） --}}
    <x-blocks position="site_top" class="mb-8 space-y-4" />

    @if (request()->routeIs('tools.*'))
        <x-blocks position="tools_top" class="mb-8 space-y-4" />
    @endif

    @yield('content')
</main>

<footer class="border-t border-slate-200 bg-white">
    <x-blocks position="site_footer" class="mx-auto w-full max-w-6xl space-y-4 px-4 pt-6" />

    <div class="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-sm text-slate-500 sm:flex-row">
        <p>{{ $site['copyright'] }}</p>

        <div class="flex flex-wrap items-center justify-center gap-2">
            @if ($site['footer_slogan'] !== '')
                <p>{{ $site['footer_slogan'] }}</p>
            @endif

            @if ($site['icp'] !== '')
                @if ($site['icp_link'] !== '')
                    <a href="{{ $site['icp_link'] }}" target="_blank" rel="noreferrer noopener" class="transition hover:text-indigo-600">
                        {{ $site['icp'] }}
                    </a>
                @else
                    <span>{{ $site['icp'] }}</span>
                @endif
            @endif
        </div>
    </div>

    {{-- 统计代码：后台「网站配置 → 页脚与版权」维护，原样输出 --}}
    @if ($site['footer_scripts'] !== '')
        {!! $site['footer_scripts'] !!}
    @endif
</footer>
</div>{{-- /#page-shell --}}

{{-- 右下角悬浮操作区：返回顶部（滚动后出现）与打赏入口；位于 #page-shell 之外，切页不重建 --}}
<div class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-3">
    <button type="button" data-back-to-top aria-label="返回顶部" title="返回顶部"
            class="pointer-events-none flex h-11 w-11 translate-y-2 items-center justify-center rounded-full border border-slate-200 glass text-slate-500 opacity-0 shadow-lg transition duration-200 hover:-translate-y-0.5 hover:border-indigo-300 hover:text-indigo-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-200">
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 19V5"></path>
            <path d="M5 12l7-7 7 7"></path>
        </svg>
    </button>

    @if ($site['donation']['visible'])
        {{-- 打赏入口：后台「网站配置 → 打赏二维码」维护，未配置收款码时不输出 --}}
        <button type="button" id="site-donate-trigger" aria-label="赞赏支持"
                class="group relative flex items-center gap-1.5 rounded-full bg-rose-500 px-4 py-2.5 text-sm font-medium text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-300">
            {{-- 纯图标按钮：悬停 / 键盘聚焦时在左侧浮出提示，与「反馈意见」保持一致 --}}
            <span aria-hidden="true"
                  class="pointer-events-none absolute right-full top-1/2 mr-2.5 -translate-y-1/2 translate-x-1 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-medium text-white opacity-0 shadow-lg transition duration-150 group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100">
                赞赏支持
            </span>

            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 21s-7.5-4.35-9.5-8.5C1.1 9.4 3 6 6.4 6c2 0 3.3 1.1 4.1 2.3.3.5 1.1.5 1.4 0C12.7 7.1 14 6 16 6c3.4 0 5.3 3.4 3.9 6.5C17.9 16.65 12 21 12 21z"/>
            </svg>
        </button>
    @endif
</div>

@if ($site['donation']['visible'])
    <div id="site-donate-modal" class="fixed inset-0 z-50 hidden bg-slate-900/60 p-4 backdrop-blur-sm">
        <div class="flex min-h-full items-center justify-center">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl" role="dialog" aria-modal="true"
                 aria-label="{{ $site['donation']['title'] }}">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">{{ $site['donation']['title'] }}</h2>
                        @if ($site['donation']['description'] !== '')
                            <p class="mt-1 text-sm leading-relaxed text-slate-500">{{ $site['donation']['description'] }}</p>
                        @endif
                    </div>

                    <button type="button" data-donate-close
                            class="shrink-0 rounded-lg px-2 py-1 text-xl leading-none text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            aria-label="关闭">&times;</button>
                </div>

                <div class="mt-5 grid gap-4 {{ count($site['donation']['qrcodes']) > 1 ? 'sm:grid-cols-2' : '' }}">
                    @foreach ($site['donation']['qrcodes'] as $qrcode)
                        <figure class="rounded-xl border border-slate-200 p-3 text-center">
                            <img src="{{ $qrcode['url'] }}" alt="{{ $qrcode['label'] }}收款码"
                                 width="192" height="192" loading="lazy" decoding="async"
                                 class="mx-auto aspect-square w-full max-w-[12rem] rounded-lg bg-slate-50 object-contain">
                            <figcaption class="mt-2 text-xs font-medium text-slate-500">{{ $qrcode['label'] }}</figcaption>
                        </figure>
                    @endforeach
                </div>

                @if ($site['donation']['note'] !== '')
                    <p class="mt-4 text-center text-xs text-slate-400">{{ $site['donation']['note'] }}</p>
                @endif
            </div>
        </div>
    </div>

    <script>
        (function () {
            var trigger = document.getElementById('site-donate-trigger');
            var modal = document.getElementById('site-donate-modal');

            if (! trigger || ! modal) {
                return;
            }

            function openModal() {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            function closeModal() {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }

            trigger.addEventListener('click', openModal);

            modal.addEventListener('click', function (event) {
                if (event.target === modal || event.target.closest('[data-donate-close]')) {
                    closeModal();
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && ! modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
        })();
    </script>
@endif

{{-- 音乐盒：按需加载。首屏只输出右下角一个入口按钮（没有播放器、没有歌单），
     用户点击后才由前端去 /music/player 取播放器片段并执行 music-player.js。
     播放器始终挂在 #page-shell 之外，加载后切页不会中断播放。 --}}
@if ($site['has_music'] ?? false)
    @include('partials.music-launcher')
@endif
</body>
</html>
