@extends('layouts.site')

@section('title', '关于')

@section('content')
    <div class="mx-auto max-w-3xl">
        <h1 class="text-3xl font-bold text-slate-900">关于这个博客</h1>

        <div class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-6 text-[15px] leading-8 text-slate-600">
            <p>
                这是一个使用 Laravel 框架搭建的简单博客示例，包含前台展示与后台管理两部分。
            </p>
            <p>
                前台支持文章列表、关键词搜索、分类筛选、文章详情与相关推荐；后台提供登录鉴权、数据概览、
                文章的增删改查以及分类管理。
            </p>
            <ul class="list-disc space-y-2 pl-5">
                <li>技术栈：Laravel + Blade + Tailwind CSS + Vite</li>
                <li>数据库：SQLite（开箱即用，可切换为 MySQL）</li>
                <li>后台入口：<a href="{{ route('admin.dashboard') }}" class="font-medium text-indigo-600 hover:underline">/admin</a></li>
                <li>
                    在线工具：<a href="{{ route('tools.index') }}" class="font-medium text-indigo-600 hover:underline">/tools</a>
                    ，包含 JSON 格式化转换、二维码生成解析、代码压缩美化、加密编码、文本处理与常用生成器
                </li>
            </ul>
            <p class="rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">
                演示账号：<span class="font-medium text-slate-700">admin@example.com</span> /
                <span class="font-medium text-slate-700">password</span>
            </p>
        </div>
    </div>
@endsection
