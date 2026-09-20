<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '首页') · {{ config('app.name') }}</title>
    <meta name="description" content="@yield('description', '一个用 Laravel 搭建的简单博客，记录技术与生活。')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('vite')
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-700 antialiased">
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white/85 backdrop-blur">
    <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-4">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold text-slate-900">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-sm font-bold text-white">博</span>
            {{ config('app.name') }}
        </a>

        <nav class="flex items-center gap-0.5 text-[13px] font-medium sm:gap-1 sm:text-sm">
            <a href="{{ route('home') }}"
               class="rounded-lg px-2.5 py-2 transition hover:bg-slate-100 sm:px-3 {{ request()->routeIs('home', 'posts.*', 'categories.*') ? 'text-indigo-600' : 'text-slate-600' }}">
                首页
            </a>
            <a href="{{ route('tools.index') }}"
               class="rounded-lg px-2.5 py-2 transition hover:bg-slate-100 sm:px-3 {{ request()->routeIs('tools.*') ? 'text-indigo-600' : 'text-slate-600' }}">
                在线工具
            </a>
            <a href="{{ route('about') }}"
               class="rounded-lg px-2.5 py-2 transition hover:bg-slate-100 sm:px-3 {{ request()->routeIs('about') ? 'text-indigo-600' : 'text-slate-600' }}">
                关于
            </a>
        </nav>

        <a href="{{ route('admin.dashboard') }}"
           class="shrink-0 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600 sm:px-3 sm:text-sm">
            后台管理
        </a>
    </div>
</header>

<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-10">
    @yield('content')
</main>

<footer class="border-t border-slate-200 bg-white">
    <div class="mx-auto flex w-full max-w-6xl flex-col items-center justify-between gap-2 px-4 py-6 text-sm text-slate-500 sm:flex-row">
        <p>&copy; {{ date('Y') }} {{ config('app.name') }} · 由 Laravel 驱动</p>
        <p>用心记录每一段值得留下的想法</p>
    </div>
</footer>
</body>
</html>
