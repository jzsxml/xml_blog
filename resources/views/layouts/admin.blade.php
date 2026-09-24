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
    @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js', 'resources/js/editor.js'])
</head>
<body class="min-h-screen bg-slate-100 text-slate-700 antialiased">
<div class="lg:flex">
    <aside class="lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 bg-slate-900 text-slate-300">
        <div class="flex items-center gap-2.5 px-5 py-5 text-white">
            @if ($site['logo'] !== '')
                <img src="{{ $site['logo'] }}" alt="{{ $site['name'] }}" class="h-9 w-auto max-w-[7rem] object-contain">
            @else
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-sm font-bold">
                    {{ mb_substr($site['name'], 0, 1) }}
                </span>
            @endif
            <span class="font-semibold">{{ $site['name'] }}</span>
        </div>

        <nav class="space-y-1 px-3 py-2 text-sm">
            <a href="{{ route('admin.dashboard') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                仪表盘
            </a>
            <a href="{{ route('admin.posts.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.posts.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                文章管理
            </a>
            <a href="{{ route('admin.categories.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.categories.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                分类管理
            </a>
            <a href="{{ route('admin.tags.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.tags.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                标签管理
            </a>
            <a href="{{ route('admin.pages.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.pages.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                单页管理
            </a>
            <a href="{{ route('admin.resources.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.resources.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                资源管理
            </a>
            <a href="{{ route('admin.bookmarks.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.bookmarks.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                收藏夹管理
            </a>
            <a href="{{ route('admin.blocks.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.blocks.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                区块管理
            </a>
            <a href="{{ route('admin.settings.edit') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.settings.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                网站配置
            </a>
            <a href="{{ route('admin.hot-platforms.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.hot-platforms.*', 'admin.hot-items.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                热榜管理
            </a>
            <a href="{{ route('admin.music.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.music.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                音乐盒
            </a>
            <a href="{{ route('admin.visits.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.visits.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                访客记录
            </a>
            <a href="{{ route('admin.tool-records.index') }}"
               class="block rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.tool-records.*') ? 'bg-indigo-600 font-medium text-white' : 'hover:bg-slate-800 hover:text-white' }}">
                工具记录
            </a>
            <a href="{{ route('home') }}" target="_blank"
               class="block rounded-lg px-3 py-2.5 transition hover:bg-slate-800 hover:text-white">
                查看前台 ↗
            </a>
        </nav>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 flex items-center justify-between gap-4 border-b border-slate-200 glass px-5 py-4 backdrop-blur">
            <div>
                <h1 class="text-lg font-semibold text-slate-900">@yield('heading', '仪表盘')</h1>
                <p class="text-xs text-slate-400">@yield('subheading', '管理你的博客内容')</p>
            </div>

            <div class="flex items-center gap-3">
                @if ($site['status'] !== 'open')
                    <a href="{{ route('admin.settings.edit') }}"
                       class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 transition hover:border-amber-300">
                        网站状态：{{ $site['status_label'] }}
                    </a>
                @endif

                <span class="hidden text-sm text-slate-500 sm:inline">{{ auth()->user()?->name }}</span>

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
</body>
</html>
