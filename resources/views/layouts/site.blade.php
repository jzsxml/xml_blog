<!DOCTYPE html>
<html lang="zh-CN">
@php
    // SEO：页面自身设置的标题/描述优先，其余回落到后台「网站配置」里的站点级设置
    $documentTitle = \App\Services\SiteSettings::pageTitle($__env->yieldContent('title'));
    $documentDescription = \App\Services\SiteSettings::description($__env->yieldContent('description'));
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $documentTitle }}</title>
    <meta name="description" content="{{ $documentDescription }}">
    @if ($site['keywords'] !== '')
        <meta name="keywords" content="{{ $site['keywords'] }}">
    @endif
    <meta name="robots" content="{{ $site['robots_index'] ? 'index,follow' : 'noindex,nofollow' }}">
    @if ($site['favicon'] !== '')
        <link rel="icon" href="{{ $site['favicon'] }}">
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
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('vite')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-700 antialiased">
{{-- 页面容器：站内切换只替换这一块；播放器在容器之外，因此音频不会中断 --}}
<div id="page-shell" class="flex min-h-screen flex-col">
<header class="sticky top-0 z-30 border-b border-slate-200 glass backdrop-blur">
    <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-4">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold text-slate-900">
            @if ($site['logo'] !== '')
                <img src="{{ $site['logo'] }}" alt="{{ $site['name'] }}" class="h-9 w-auto max-w-[9rem] object-contain">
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

            // 导航项集中定义：桌面端与移动端菜单共用，避免两处维护
            $navItems = [
                ['url' => route('home'), 'label' => '首页', 'active' => request()->routeIs('home', 'posts.*', 'categories.*', 'tags.*')],
                ['url' => route('tools.index'), 'label' => '在线工具', 'active' => request()->routeIs('tools.*')],
                ['url' => route('resources.index'), 'label' => '资源下载', 'active' => request()->routeIs('resources.*')],
                ['url' => route('bookmarks.index'), 'label' => '收藏夹', 'active' => request()->routeIs('bookmarks.*')],
                ['url' => route('hot.index'), 'label' => '热榜', 'active' => request()->routeIs('hot.*')],
                ['url' => route('music.index'), 'label' => '音乐盒', 'active' => request()->routeIs('music.*')],
            ];

            // 导航中的单页由后台「单页管理」维护
            foreach ($navPages ?? [] as $navPage) {
                $navItems[] = [
                    'url' => route('pages.show', $navPage),
                    'label' => $navPage->title,
                    'active' => $currentPageSlug === $navPage->slug,
                ];
            }
        @endphp

        {{-- 桌面端导航：窄屏隐藏，改由右侧「菜单」按钮展开 --}}
        <nav class="hidden items-center gap-1 text-sm font-medium lg:flex">
            @foreach ($navItems as $item)
                <a href="{{ $item['url'] }}"
                   class="rounded-lg px-3 py-2 transition hover:bg-slate-100 {{ $item['active'] ? 'text-indigo-600' : 'text-slate-600' }}">
                    {{ $item['label'] }}
                </a>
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

            <a href="{{ route('admin.dashboard') }}"
               class="hidden rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600 lg:inline-flex">
                后台管理
            </a>

            {{-- 窄屏菜单开关：点击展开全部栏目（图标状态由 app.js 切换） --}}
            <button type="button"
                    data-nav-toggle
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

    {{-- 窄屏展开菜单：栏目 + 后台管理 --}}
    <div id="site-nav-menu" data-nav-menu class="hidden border-t border-slate-200 bg-white lg:hidden">
        <nav class="mx-auto flex w-full max-w-6xl flex-col gap-0.5 px-4 py-3 text-sm font-medium">
            @foreach ($navItems as $item)
                <a href="{{ $item['url'] }}"
                   class="rounded-lg px-3 py-2.5 transition hover:bg-slate-100 {{ $item['active'] ? 'bg-indigo-50 text-indigo-600' : 'text-slate-600' }}">
                    {{ $item['label'] }}
                </a>
            @endforeach

            <a href="{{ route('admin.dashboard') }}"
               class="mt-1 rounded-lg border border-slate-200 px-3 py-2.5 text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">
                后台管理
            </a>
        </nav>
    </div>
</header>

<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-10">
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
        <button type="button" id="site-donate-trigger"
                class="flex items-center gap-1.5 rounded-full bg-rose-500 px-4 py-2.5 text-sm font-medium text-white shadow-lg shadow-rose-500/25 transition hover:bg-rose-600">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 21s-7.5-4.35-9.5-8.5C1.1 9.4 3 6 6.4 6c2 0 3.3 1.1 4.1 2.3.3.5 1.1.5 1.4 0C12.7 7.1 14 6 16 6c3.4 0 5.3 3.4 3.9 6.5C17.9 16.65 12 21 12 21z"/>
            </svg>
            {{ $site['donation']['title'] }}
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

{{-- 音乐盒播放器：在 #page-shell 之外，切页不销毁，播放不会中断 --}}
@include('partials.music-player')
</body>
</html>
