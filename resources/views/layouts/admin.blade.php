<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '仪表盘') · 后台管理</title>
    @include('partials.favicon')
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
    {{-- 侧边栏折叠状态：同样先于样式应用，避免刷新时先展开再收起闪一下 --}}
    <script>
        (function () {
            try {
                document.documentElement.dataset.adminCollapsed =
                    localStorage.getItem('admin:sidebar-collapsed') === '1' ? 'true' : 'false';
            } catch (error) {
                /* 隐私模式下按展开处理 */
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js', 'resources/js/editor.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-700 antialiased">
@php
    // 后台菜单集中定义：既省掉十几段几乎相同的 <a>，也让图标与折叠态集中维护。
    // match 用于「子页面也算选中」的路由匹配，缺省时用 route 自身。
    // icon 是自维护的 Feather 风格 SVG 内容（24×24、stroke 描边），
    // 展开时显示在文字左侧，折叠后只剩它居中显示。
    $adminMenus = [
        [
            'route' => 'admin.dashboard',
            'label' => '仪表盘',
            'icon' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        ],
        [
            'route' => 'admin.posts.index',
            'label' => '文章管理',
            'match' => 'admin.posts.*',
            'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        ],
        [
            'route' => 'admin.categories.index',
            'label' => '分类管理',
            'match' => 'admin.categories.*',
            'icon' => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        ],
        [
            'route' => 'admin.tags.index',
            'label' => '标签管理',
            'match' => 'admin.tags.*',
            'icon' => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        ],
        [
            'route' => 'admin.pages.index',
            'label' => '单页管理',
            'match' => 'admin.pages.*',
            'icon' => '<path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><polyline points="13 2 13 9 20 9"/>',
        ],
        [
            'route' => 'admin.resources.index',
            'label' => '资源管理',
            'match' => 'admin.resources.*',
            'icon' => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        ],
        [
            'route' => 'admin.bookmarks.index',
            'label' => '收藏夹管理',
            'match' => 'admin.bookmarks.*',
            'icon' => '<path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>',
        ],
        [
            'route' => 'admin.blocks.index',
            'label' => '区块管理',
            'match' => 'admin.blocks.*',
            'icon' => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
        ],
        [
            'route' => 'admin.settings.edit',
            'label' => '网站配置',
            'match' => 'admin.settings.*',
            'icon' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        ],
        [
            'route' => 'admin.hot-platforms.index',
            'label' => '热榜管理',
            'match' => 'admin.hot-platforms.*,admin.hot-items.*',
            'icon' => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        ],
        [
            'route' => 'admin.music.index',
            'label' => '音乐盒',
            'match' => 'admin.music.*',
            'icon' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        ],
        [
            'route' => 'admin.visits.index',
            'label' => '访客记录',
            'match' => 'admin.visits.*',
            'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        ],
        [
            'route' => 'admin.tool-records.index',
            'label' => '工具记录',
            'match' => 'admin.tool-records.*',
            'icon' => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        ],
        [
            'route' => 'admin.tool-feedbacks.index',
            'label' => '问题反馈',
            'match' => 'admin.tool-feedbacks.*',
            'icon' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8z"/>',
        ],
    ];

    // 侧边栏分组：只维护「组名 → 路由名」的对应关系，图标与 match 仍留在上面的定义里
    $adminMenuGroups = [
        '概览' => ['admin.dashboard'],
        '内容' => ['admin.posts.index', 'admin.categories.index', 'admin.tags.index'],
        '资源' => ['admin.pages.index', 'admin.resources.index', 'admin.bookmarks.index', 'admin.blocks.index'],
        '运营' => ['admin.hot-platforms.index', 'admin.music.index', 'admin.visits.index', 'admin.tool-records.index', 'admin.tool-feedbacks.index'],
        '系统' => ['admin.settings.edit'],
    ];

    $adminMenusByRoute = collect($adminMenus)->keyBy('route');

    // 拍平成「组标题 / 菜单」两类行，模板里只跑一层循环，折叠态也能整条收起
    $adminMenuRows = [];

    foreach ($adminMenuGroups as $groupLabel => $groupRoutes) {
        $adminMenuRows[] = ['type' => 'group', 'label' => $groupLabel];

        foreach ($groupRoutes as $groupRoute) {
            if ($menu = $adminMenusByRoute->get($groupRoute)) {
                $adminMenuRows[] = ['type' => 'menu', 'menu' => $menu];
            }
        }
    }
@endphp
<div class="lg:flex">
    <aside class="admin-sidebar">
        <div class="admin-sidebar-brand">
            @if ($site['logo'] !== '')
                <img src="{{ $site['logo'] }}" alt="{{ $site['name'] }}" class="h-9 w-auto max-w-28 object-contain">
            @else
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-indigo-600 text-sm font-bold">
                    {{ mb_substr($site['name'], 0, 1) }}
                </span>
            @endif
            <span class="admin-sidebar-label truncate">{{ $site['name'] }}</span>
        </div>

        <nav class="space-y-1 px-3 py-2 text-sm">
            @foreach ($adminMenuRows as $row)
                @if ($row['type'] === 'group')
                    <p class="admin-sidebar-group">{{ $row['label'] }}</p>

                    @continue
                @endif

                @php
                    $menu = $row['menu'];
                    $active = request()->routeIs(...explode(',', $menu['match'] ?? $menu['route']));
                    // 服务端算好拼音与首字母缩写（「文章管理」→ wenzhangguanli / wzgl），
                    // 前端只做字符串匹配，不必为此引入拼音库
                    $han = preg_replace('~[^\p{Han}]~u', '', $menu['label']);
                    $pinyin = $han === '' ? '' : implode('', \Overtrue\Pinyin\Pinyin::sentence($han, 'none')->all());
                    $abbr = $han === '' ? '' : implode('', \Overtrue\Pinyin\Pinyin::abbr($han)->all());
                @endphp
                <a href="{{ route($menu['route']) }}"
                   title="{{ $menu['label'] }}"
                   data-menu-keywords="{{ $menu['label'] }} {{ $pinyin }} {{ $abbr }}"
                   class="admin-sidebar-link {{ $active ? 'admin-sidebar-link-active' : 'hover:bg-slate-800 hover:text-white' }}">
                    <svg class="admin-sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        {!! $menu['icon'] !!}
                    </svg>
                    <span class="admin-sidebar-label truncate">{{ $menu['label'] }}</span>
                </a>
            @endforeach

            <p class="admin-sidebar-group">站点</p>

            @php
                $han = preg_replace('~[^\p{Han}]~u', '', '查看前台');
                $pinyin = implode('', \Overtrue\Pinyin\Pinyin::sentence($han, 'none')->all());
                $abbr = implode('', \Overtrue\Pinyin\Pinyin::abbr($han)->all());
            @endphp
            <a href="{{ route('home') }}" target="_blank" title="查看前台"
               data-menu-keywords="查看前台 {{ $pinyin }} {{ $abbr }}"
               class="admin-sidebar-link hover:bg-slate-800 hover:text-white">
                <svg class="admin-sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                    <polyline points="15 3 21 3 21 9"/>
                    <line x1="10" y1="14" x2="21" y2="3"/>
                </svg>
                <span class="admin-sidebar-label truncate">查看前台 ↗</span>
            </a>
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-slate-200 glass px-5 py-4 backdrop-blur">
            <div class="flex min-w-0 items-center gap-3">
                {{-- 侧边栏折叠：仅 lg 以上生效，状态记在浏览器本地 --}}
                <button type="button"
                        data-admin-sidebar-toggle
                        aria-expanded="true"
                        title="收起侧边栏"
                        class="hidden h-9 w-9 shrink-0 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600 lg:grid">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                        <path d="M9 3v18"></path>
                    </svg>
                </button>

                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold text-slate-900">@yield('heading', '仪表盘')</h1>
                    <p class="truncate text-xs text-slate-400">@yield('subheading', '管理你的博客内容')</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                @if ($site['status'] !== 'open')
                    <a href="{{ route('admin.settings.edit') }}"
                       class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 transition hover:border-amber-300">
                        网站状态：{{ $site['status_label'] }}
                    </a>
                @endif

                <span class="hidden text-sm text-slate-500 sm:inline">{{ auth()->user()?->name }}</span>

                {{-- 菜单搜索：唤起由 admin.js 处理，Ctrl / Cmd + K 也可以 --}}
                <button type="button"
                        data-admin-search-open
                        aria-label="搜索菜单"
                        title="搜索菜单（Ctrl + K）"
                        class="flex h-9 items-center gap-2 rounded-lg border border-slate-200 px-2.5 text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <kbd class="hidden text-[11px] font-medium lg:inline">Ctrl K</kbd>
                </button>

                {{-- 全屏：图标与提示由 admin.js 同步，小屏隐藏（移动端全屏意义不大） --}}
                <button type="button"
                        data-admin-fullscreen
                        aria-label="进入全屏"
                        title="进入全屏"
                        class="hidden h-9 w-9 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-indigo-300 hover:text-indigo-600">
                    <svg data-fullscreen-icon="enter" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M16 21h3a2 2 0 0 0 2-2v-3M8 21H5a2 2 0 0 1-2-2v-3"></path>
                    </svg>
                    <svg data-fullscreen-icon="exit" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M8 3v3a2 2 0 0 1-2 2H3M16 3v3a2 2 0 0 0 2 2h3M16 21v-3a2 2 0 0 1 2-2h3M8 21v-3a2 2 0 0 0-2-2H3"></path>
                    </svg>
                </button>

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

                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 transition hover:border-rose-300 hover:text-rose-600">
                        退出登录
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 px-5 py-6">
            @if (session('success'))
                <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    <span class="font-semibold">成功</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                    <p class="font-semibold">请检查以下问题：</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

{{-- 菜单搜索浮层：菜单项由 admin.js 从侧边栏读取，加入口时不用两边同步 --}}
<div data-admin-search hidden class="admin-search">
    <div class="admin-search-panel" role="dialog" aria-modal="true" aria-label="搜索菜单">
        <div class="admin-search-head">
            <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text"
                   data-admin-search-input
                   autocomplete="off"
                   placeholder="搜索菜单，支持拼音 / 首字母，回车打开…"
                   class="min-w-0 flex-1 border-0 bg-transparent text-sm text-slate-700 outline-none placeholder:text-slate-400">
            <kbd class="admin-kbd">Esc</kbd>
        </div>

        <ul data-admin-search-results class="admin-search-results"></ul>

        <p data-admin-search-empty class="admin-search-empty hidden">没有匹配的菜单</p>
    </div>
</div>
</body>
</html>
