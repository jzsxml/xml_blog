@extends('layouts.site')

@section('title', '在线工具')
@section('description', 'JSON 解析转换、二维码、代码压缩格式化、加密编码、汉字拼音、简繁转换、金额大写、大小写全角半角、文本处理等常用在线工具。')

@section('content')
    <header class="mb-8 rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 px-6 py-10 text-white sm:px-10">
        <p class="text-sm font-medium uppercase tracking-widest text-indigo-200">Online Tools</p>
        <h1 class="mt-3 text-3xl font-bold sm:text-4xl">在线工具集合</h1>
        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
            共 20 个工具，覆盖开发调试、中文处理与日常效率场景。大部分在浏览器本地完成，
            汉字拼音、简繁转换、金额大写、IP 查询、视频解析、图片处理、PDF 处理与视频处理由服务端接口计算，数据不会长期保存。
        </p>
    </header>

    {{-- 工具搜索 + 最近使用（记录保存在浏览器本地） --}}
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <input type="search" data-tool-search placeholder="搜索工具：名称、用途、标签…"
               class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 sm:max-w-md">
        <span data-tool-search-count class="text-sm text-slate-400"></span>
        <button type="button" data-tool-search-clear class="hidden text-sm text-slate-400 transition hover:text-slate-600">清空关键词</button>
    </div>

    <section data-recent-tools class="mb-8 hidden rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-slate-800">最近使用</h2>
            <button type="button" data-recent-clear class="text-xs text-slate-400 transition hover:text-rose-500">清空记录</button>
        </div>
        <ul data-recent-list class="mt-3 grid gap-1.5 sm:grid-cols-2 lg:grid-cols-3"></ul>
    </section>

    <div data-tool-search-empty class="mb-8 hidden rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
        <p class="text-slate-500">没有找到匹配的工具，换个关键词试试。</p>
    </div>

    @php
        $groups = [
            '开发工具' => [
                [
                    'route' => 'tools.json',
                    'name' => 'JSON 解析 / 格式化',
                    'desc' => '校验语法并定位错误行列，一键格式化、压缩、转义，转换为 JS 对象、TypeScript 接口与 PHP 数组。',
                    'tags' => ['格式化', '压缩', '校验', 'TS / PHP'],
                    'icon' => '{ }',
                    'color' => 'from-amber-500 to-orange-500',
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
                    'route' => 'tools.markup',
                    'name' => 'JS / HTML 转换',
                    'desc' => 'HTML 转义为 JS 字符串、模板字符串或 document.write，也可反向还原并处理 HTML 实体。',
                    'tags' => ['转义', 'document.write', '实体'],
                    'icon' => '⇄',
                    'color' => 'from-slate-500 to-slate-700',
                ],
            ],
            '中文处理' => [
                [
                    'route' => 'tools.pinyin',
                    'name' => '汉字转拼音',
                    'desc' => '服务端词库识别多音字，支持整句、词组、姓名、首字母缩写与 URL slug，声调可选符号或数字。',
                    'tags' => ['多音字', '首字母', 'slug'],
                    'icon' => 'ㄆ',
                    'color' => 'from-rose-500 to-pink-500',
                ],
                [
                    'route' => 'tools.chinese',
                    'name' => '简体 / 繁体转换',
                    'desc' => '基于 OpenCC 词典，支持台湾正体、香港繁体与日本新字体，可选择词汇级本地化用词转换。',
                    'tags' => ['OpenCC', '台湾 / 香港', '词汇级'],
                    'icon' => '简',
                    'color' => 'from-emerald-500 to-teal-500',
                ],
                [
                    'route' => 'tools.rmb',
                    'name' => '人民币金额大写',
                    'desc' => '数字与大写金额双向转换，自动处理零、万、亿进位与元角分规则，支持千分位与四舍五入。',
                    'tags' => ['壹贰叁', '元角分', '双向'],
                    'icon' => '¥',
                    'color' => 'from-red-500 to-rose-500',
                ],
                [
                    'route' => 'tools.case',
                    'name' => '大小写 / 全角半角',
                    'desc' => '大小写切换、camelCase、snake_case 等命名风格转换，以及全角半角互转与空白处理。',
                    'tags' => ['命名风格', '全角半角', '空白'],
                    'icon' => 'Aa',
                    'color' => 'from-indigo-500 to-blue-500',
                ],
                [
                    'route' => 'tools.text',
                    'name' => '文本处理',
                    'desc' => '批量去重、排序、去空行、加行号，并统计字符数、词数、行数与 UTF-8 字节数。',
                    'tags' => ['去重', '排序', '统计'],
                    'icon' => '¶',
                    'color' => 'from-orange-500 to-amber-500',
                ],
                [
                    'route' => 'tools.punycode',
                    'name' => '中文域名转码',
                    'desc' => '把中文域名（IDN）转换成 Punycode 标准编码（xn-- 前缀），支持粘贴整条链接、逐段对照与一键复制。',
                    'tags' => ['Punycode', 'IDN', 'xn--'],
                    'icon' => '域',
                    'color' => 'from-cyan-500 to-blue-500',
                ],
            ],
            '实用工具' => [
                [
                    'route' => 'tools.qrcode',
                    'name' => '二维码生成 / 解析',
                    'desc' => '把文本或链接生成二维码，可调尺寸、容错级别与配色并下载 PNG；也可上传图片识别内容。',
                    'tags' => ['生成', '下载 PNG', '识别'],
                    'icon' => '▦',
                    'color' => 'from-teal-500 to-emerald-500',
                ],
                [
                    'route' => 'tools.image',
                    'name' => '图片处理',
                    'desc' => '上传图片即可压缩优化、按尺寸裁剪，并添加文字或图片水印；支持转成 JPEG / PNG / WebP，处理结果直接下载。',
                    'tags' => ['压缩优化', '裁剪', '水印'],
                    'icon' => '🖼',
                    'color' => 'from-emerald-500 to-cyan-500',
                ],
                [
                    'route' => 'tools.pdf',
                    'name' => 'PDF 工具',
                    'desc' => '合并多个 PDF、按页拆分打包、添加文字或图片水印、设置打开密码与操作权限，也能把图片与文本文件转成 PDF。',
                    'tags' => ['合并 / 拆分', '水印', '加密 / 转 PDF'],
                    'icon' => 'PDF',
                    'color' => 'from-rose-500 to-orange-500',
                ],
                [
                    'route' => 'tools.video-process',
                    'name' => '视频处理',
                    'desc' => '视频转码（MP4 H.264 / H.265、WebM VP9）、按时间点截图、多视频合并、图片或文字水印、提取音频（MP3 / M4A / WAV / FLAC）。',
                    'tags' => ['转码 / 合并', '截图 / 水印', '提取音频'],
                    'icon' => '🎞',
                    'color' => 'from-violet-500 to-purple-600',
                ],
                [
                    'route' => 'tools.calendar',
                    'name' => '万年历',
                    'desc' => '公历农历对照日历，查看节气节日、干支生肖、宜忌冲煞与法定节假日，并支持日期相差、日期加减、农历与公历互转。',
                    'tags' => ['农历 / 节气', '宜忌黄历', '日期计算'],
                    'icon' => '历',
                    'color' => 'from-amber-500 to-yellow-600',
                ],
                [
                    'route' => 'tools.generate',
                    'name' => '生成 / 转换',
                    'desc' => 'UUID、随机密码、随机字符串与占位文本生成，Unix 时间戳、颜色、进制之间相互转换。',
                    'tags' => ['UUID', '时间戳', '颜色 / 进制'],
                    'icon' => '⚙',
                    'color' => 'from-cyan-500 to-sky-500',
                ],
                [
                    'route' => 'tools.ip',
                    'name' => 'IP 地址查询',
                    'desc' => '离线库查询 IP 的国家、地区、城市与运营商，并判断地址类型、换算格式、计算 IPv4 网段。',
                    'tags' => ['归属地', '私网判断', '网段计算'],
                    'icon' => 'IP',
                    'color' => 'from-blue-500 to-indigo-500',
                ],
                [
                    'route' => 'tools.video',
                    'name' => 'B 站视频解析',
                    'desc' => '粘贴 B 站视频地址即可解析真实播放地址，支持清晰度与格式选择、在线预览、直链复制与下载。',
                    'tags' => ['BV / av', '真实地址', '在线预览'],
                    'icon' => '▶',
                    'color' => 'from-pink-500 to-rose-500',
                ],
                [
                    'route' => 'tools.short-video',
                    'name' => '短视频去水印',
                    'desc' => '粘贴抖音、快手、小红书、微博、今日头条、皮皮虾分享链接，解析无水印视频、封面、作者与背景音乐，支持图集与实况图。',
                    'tags' => ['抖音 / 快手', '无水印', '图集'],
                    'icon' => '🎬',
                    'color' => 'from-fuchsia-500 to-pink-500',
                ],
                [
                    'route' => 'tools.vip-video',
                    'name' => 'VIP 视频解析',
                    'desc' => '粘贴腾讯、爱奇艺、优酷、芒果等平台的播放地址，选择解析接口后即可在页面内直接播放；解析接口由站长在后台自定义。',
                    'tags' => ['多平台', '在线播放', '接口自定义'],
                    'icon' => 'VIP',
                    'color' => 'from-orange-500 to-amber-500',
                ],
            ],
        ];
    @endphp

    @foreach ($groups as $groupName => $tools)
        <section class="mb-8" data-tool-section>
            <div class="mb-4 flex items-center gap-3">
                <h2 class="text-lg font-semibold text-slate-900">{{ $groupName }}</h2>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs text-slate-500">{{ count($tools) }} 个工具</span>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($tools as $tool)
                    <a href="{{ route($tool['route']) }}"
                       data-tool-item
                       data-tool-link
                       data-tool-route="{{ $tool['route'] }}"
                       data-tool-name="{{ $tool['name'] }}"
                       data-tool-keywords="{{ $tool['name'] }} {{ $tool['desc'] }} {{ implode(' ', $tool['tags']) }}"
                       class="group flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br {{ $tool['color'] }} text-sm font-bold text-white">
                            {{ $tool['icon'] }}
                        </span>

                        <h3 class="mt-4 text-lg font-semibold text-slate-900 transition group-hover:text-indigo-600">
                            {{ $tool['name'] }}
                        </h3>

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
        </section>
    @endforeach

    <div class="mt-2 rounded-2xl border border-slate-200 bg-white p-6">
        <h2 class="text-base font-semibold text-slate-900">使用说明</h2>
        <ul class="mt-3 grid gap-2 text-sm leading-relaxed text-slate-500 sm:grid-cols-3">
            <li class="rounded-xl bg-slate-50 px-4 py-3">多数工具在浏览器本地执行；汉字拼音、简繁转换与金额大写调用服务端接口完成。</li>
            <li class="rounded-xl bg-slate-50 px-4 py-3">服务端接口位于 <code class="rounded bg-white px-1.5 py-0.5 text-xs">/api/tools/*</code>，限流 60 次/分钟，可被其他应用复用。</li>
            <li class="rounded-xl bg-slate-50 px-4 py-3">如需扩展新工具，在 <code class="rounded bg-white px-1.5 py-0.5 text-xs">resources/js/tools</code> 下新增入口即可。</li>
        </ul>
    </div>

    @push('vite')
        @vite('resources/js/tools/index.js')
    @endpush
@endsection
