<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>登录 · 后台管理</title>
    {{-- 皮肤（白天 / 黑夜）：与全站保持一致，避免登录页与后台其他页面配色不一致 --}}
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
</head>
<body class="grid min-h-screen place-items-center bg-slate-900 px-4 antialiased">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center text-white">
            @php
                $siteLogo = \App\Services\SiteSettings::logoUrl();
                $siteName = \App\Services\SiteSettings::siteName();
            @endphp

            @if ($siteLogo !== '')
                <img src="{{ $siteLogo }}" alt="{{ $siteName }}" class="mx-auto mb-3 h-12 w-auto max-w-[9rem] object-contain">
            @else
                <span class="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-2xl bg-indigo-600 text-lg font-bold">
                    {{ mb_substr($siteName, 0, 1) }}
                </span>
            @endif

            {{-- 站点名称与 LOGO 由后台「网站配置」维护 --}}
            <h1 class="text-xl font-semibold">{{ \App\Services\SiteSettings::siteName() }} 后台</h1>
            <p class="mt-1 text-sm text-slate-400">请使用管理员账号登录</p>
        </div>

        <form action="{{ route('admin.login.attempt') }}" method="POST"
              class="space-y-4 rounded-2xl bg-white p-6 shadow-xl">
            @csrf

            @if (session('success'))
                <p class="rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('success') }}</p>
            @endif

            @if ($errors->any())
                <p class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">{{ $errors->first() }}</p>
            @endif

            <div>
                <label for="email" class="mb-1.5 block text-sm font-medium text-slate-600">邮箱</label>
                <input id="email" type="email" name="email" value="{{ old('email', 'admin@example.com') }}" required autofocus
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-medium text-slate-600">密码</label>
                <input id="password" type="password" name="password" required
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-700 outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-500">
                <input type="checkbox" name="remember" value="1"
                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                记住我
            </label>

            <button type="submit"
                    class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                登录
            </button>

            <p class="text-center text-xs text-slate-400">演示账号：admin@example.com / password</p>
        </form>

        <p class="mt-6 text-center text-sm">
            <a href="{{ route('home') }}" class="text-slate-400 transition hover:text-white">← 返回博客首页</a>
        </p>
    </div>
</body>
</html>
