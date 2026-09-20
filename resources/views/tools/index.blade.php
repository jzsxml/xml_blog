@extends('layouts.site')

@section('title', '在线工具')
@section('description', 'JSON 解析、二维码生成解析、代码压缩格式化、加密解密、文本处理等常用在线工具，全部在浏览器本地完成。')

@section('content')
    <header class="mb-8 rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 px-6 py-10 text-white sm:px-10">
        <p class="text-sm font-medium uppercase tracking-widest text-indigo-200">Online Tools</p>
        <h1 class="mt-3 text-3xl font-bold sm:text-4xl">在线工具集合</h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
            JSON 解析与转换、二维码生成与识别、代码压缩格式化、加密编码、文本处理、生成与单位转换。
            所有计算都在浏览器本地完成，数据不会上传到服务器。
        </p>
    </header>

    @php
        $tools = [
            [
                'route' => 'tools.json',
                'name' => 'JSON 解析 / 格式化',
                'desc' => '校验语法并显示错误位置，一键格式化、压缩、转义，还可转换为 JS 对象、TypeScript 接口与 PHP 数组。',
                'tags' => ['格式化', '压缩', '校验', 'TS / PHP'],
                'icon' => '{ }',
                'color' => 'from-amber-500 to-orange-500',
            ],
            [
                'route' => 'tools.qrcode',
                'name' => '二维码生成 / 解析',
                'desc' => '把文本、链接生成二维码，可调尺寸、容错级别与配色并下载 PNG；也支持上传图片识别二维码内容。',
                'tags' => ['生成', '下载 PNG', '图片识别'],
                'icon' => '▦',
                'color' => 'from-emerald-500 to-teal-500',
            ],
            [
                'route' => 'tools.code',
                'name' => '代码压缩 / 格式化',
                'desc' => '支持 JavaScript、CSS、HTML、JSON、SQL 的压缩与美化，实时显示体积与压缩比。',
                'tags' => ['JS / CSS', 'HTML / SQL', '压缩比'],
                'icon' => '</>',
                'color' => 'from-sky-500 to-blue-500',
            ],
            [
                'route' => 'tools.crypto',
                'name' => '加密 / 编码',
                'desc' => 'Base64、URL、十六进制编解码，MD5 与 SHA 系列哈希计算，AES 对称加密解密。',
                'tags' => ['Base64', 'MD5 / SHA', 'AES'],
                'icon' => '🔒',
                'color' => 'from-violet-500 to-purple-500',
            ],
            [
                'route' => 'tools.text',
                'name' => '文本处理',
                'desc' => '批量大小写转换、去重、排序、去空行、加行号，并统计字符数、单词数与字节数。',
                'tags' => ['去重', '排序', '统计'],
                'icon' => '¶',
                'color' => 'from-rose-500 to-pink-500',
            ],
            [
                'route' => 'tools.generate',
                'name' => '生成 / 转换',
                'desc' => 'UUID、随机密码、随机字符串与占位文本生成，Unix 时间戳、颜色、进制之间的相互转换。',
                'tags' => ['UUID', '时间戳', '颜色 / 进制'],
                'icon' => '⚙',
                'color' => 'from-cyan-500 to-sky-500',
            ],
        ];
    @endphp

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($tools as $tool)
            <a href="{{ route($tool['route']) }}"
               class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                <span class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br {{ $tool['color'] }} text-sm font-bold text-white">
                    {{ $tool['icon'] }}
                </span>

                <h2 class="mt-4 text-lg font-semibold text-slate-900 transition group-hover:text-indigo-600">
                    {{ $tool['name'] }}
                </h2>

                <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-500">{{ $tool['desc'] }}</p>

                <div class="mt-4 flex flex-wrap gap-1.5">
                    @foreach ($tool['tags'] as $tag)
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[11px] font-medium text-slate-500">{{ $tag }}</span>
                    @endforeach
                </div>

                <span class="mt-4 text-sm font-medium text-indigo-600">开始使用 →</span>
            </a>
        @endforeach
    </div>

    <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-base font-semibold text-slate-900">使用说明</h2>
        <ul class="mt-3 grid gap-2 text-sm leading-relaxed text-slate-500 sm:grid-cols-3">
            <li class="rounded-xl bg-slate-50 px-4 py-3">所有处理均在浏览器本地执行，关闭页面后数据即消失，不会上传服务器。</li>
            <li class="rounded-xl bg-slate-50 px-4 py-3">支持一键复制与下载结果，快捷键为系统默认复制粘贴。</li>
            <li class="rounded-xl bg-slate-50 px-4 py-3">加密工具仅用于数据编码与校验，请勿用于存储重要口令。</li>
        </ul>
    </div>
@endsection
