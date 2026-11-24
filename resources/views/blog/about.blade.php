@extends('layouts.site')

@section('title', $page->title)
@section('description', $page->description ?: '了解本站定位、栏目入口、数据处理原则与个人维护说明。')

@section('content')
    @php
        $displayName = $profile['name'] !== '' ? $profile['name'] : $siteName;
        $heroBio = $profile['bio'] !== '' ? $profile['bio'] : ($slogan !== '' ? $slogan : '把笔记、工具和常用资源收进同一个角落，打开就能用。');
        $highlights = [
            [
                'title' => '开箱即用',
                'desc' => '工具在浏览器或服务器上即时处理，少跳转、少安装，专为「顺手解决一件事」而写。',
                'icon' => '<path d="M13 2 3 14h7l-1 8 10-12h-7l1-8z"/>',
            ],
            [
                'title' => '长期可追',
                'desc' => '文章按分类与标签归档，支持搜索与阅读量统计，方便回溯和分享单篇链接。',
                'icon' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
            ],
            [
                'title' => '边界清楚',
                'desc' => '哪些在本地算、哪些走服务端、结果留多久，尽量写明白，避免「上传了不知道去哪了」。',
                'icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            ],
        ];
        $sections = [
            ['label' => '文章栏目', 'desc' => '分类、标签与搜索', 'url' => route('posts.index'), 'count' => $stats['posts'].' 篇'],
            ['label' => '在线工具', 'desc' => $toolGroupCount.' 个分类 · 开发到日常', 'url' => route('tools.index'), 'count' => $toolCount.' 个'],
            ['label' => '资源下载', 'desc' => '直链小文件 + 网盘大文件', 'url' => route('resources.index'), 'count' => null],
            ['label' => '收藏夹', 'desc' => '常用网址与标签筛选', 'url' => route('bookmarks.index'), 'count' => null],
            ['label' => '热榜', 'desc' => '多平台热门汇总', 'url' => route('hot.index'), 'count' => null],
        ];
        if ($hasMusic) {
            $sections[] = ['label' => '音乐盒', 'desc' => '做事时的背景音乐', 'url' => route('music.index'), 'count' => null];
        }
    @endphp

    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_17.5rem]">
        <div class="min-w-0">
            <x-seo.breadcrumbs :items="[
                ['name' => '首页', 'url' => route('home')],
                ['name' => $page->title],
            ]" />

            <header class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-600 via-indigo-500 to-violet-600 px-6 py-10 text-white shadow-lg sm:px-10 sm:py-12">
                <div aria-hidden="true" class="pointer-events-none absolute -right-16 top-0 h-72 w-72 rounded-full bg-white/10 blur-3xl"></div>
                <div aria-hidden="true" class="pointer-events-none absolute -bottom-24 left-1/4 h-56 w-56 rounded-full bg-violet-400/25 blur-3xl"></div>

                <div class="relative z-10 flex flex-col gap-6 sm:flex-row sm:items-center sm:gap-8">
                    <div class="mx-auto h-24 w-24 shrink-0 overflow-hidden rounded-2xl bg-white/15 shadow-lg ring-4 ring-white/20 sm:mx-0">
                        @if ($profile['avatar'] !== '')
                            <img src="{{ $profile['avatar'] }}" alt="{{ $displayName }}" width="96" height="96"
                                 class="h-full w-full object-cover" decoding="async">
                        @else
                            <span class="grid h-full w-full place-items-center text-3xl font-bold text-white">
                                {{ mb_substr($displayName, 0, 1) }}
                            </span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 text-center sm:text-left">
                        <p class="text-xs font-semibold uppercase tracking-[0.25em] text-indigo-100/90">About</p>
                        <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">{{ $page->title }}</h1>
                        <p class="mt-3 max-w-xl text-sm leading-relaxed text-indigo-50/95 sm:text-base">{{ $heroBio }}</p>

                        <dl class="mt-5 flex flex-wrap justify-center gap-2 text-xs sm:justify-start">
                            <div class="rounded-full bg-white/10 px-3 py-1 backdrop-blur">
                                <dt class="sr-only">文章数</dt>
                                <dd>{{ $stats['posts'] }} 篇文章</dd>
                            </div>
                            <div class="rounded-full bg-white/10 px-3 py-1 backdrop-blur">
                                <dt class="sr-only">工具数</dt>
                                <dd>{{ $toolCount }} 个在线工具</dd>
                            </div>
                            <div class="rounded-full bg-white/10 px-3 py-1 backdrop-blur">
                                <dt class="sr-only">更新日期</dt>
                                <dd>更新于 {{ $page->updated_at?->format('Y-m-d') }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </header>

            <p class="mt-8 text-base leading-relaxed text-slate-600">
                {{ $page->description ?: '这里不是「严肃官网」，更像一个人长期打理的知识抽屉：写着学习与实践的笔记，塞着做项目时顺手写的在线小工具，还有下载、收藏和热榜入口。你不需要先了解全站结构——从下面任意一块点进去就行。' }}
            </p>

            <section class="mt-10" aria-labelledby="about-values-heading">
                <h2 id="about-values-heading" class="text-lg font-semibold text-slate-900">为什么做成这样</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    @foreach ($highlights as $item)
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">{!! $item['icon'] !!}</svg>
                            </span>
                            <h3 class="mt-3 text-sm font-semibold text-slate-900">{{ $item['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-500">{{ $item['desc'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>

            <section class="mt-10" aria-labelledby="about-sections-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 id="about-sections-heading" class="text-lg font-semibold text-slate-900">站点地图 · 从哪里逛起</h2>
                    <a href="{{ route('home') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">回首页看看 →</a>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($sections as $section)
                        <a href="{{ $section['url'] }}"
                           class="group flex items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-200 hover:shadow-md">
                            <div class="min-w-0">
                                <h3 class="font-semibold text-slate-900 transition group-hover:text-indigo-600">{{ $section['label'] }}</h3>
                                <p class="mt-1 text-sm text-slate-500">{{ $section['desc'] }}</p>
                            </div>
                            @if ($section['count'])
                                <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium tabular-nums text-slate-600">{{ $section['count'] }}</span>
                            @else
                                <span class="shrink-0 text-slate-300 transition group-hover:text-indigo-400" aria-hidden="true">→</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="mt-10 rounded-2xl border border-slate-200 bg-slate-50/80 p-6 sm:p-8" aria-labelledby="about-privacy-heading">
                <h2 id="about-privacy-heading" class="text-lg font-semibold text-slate-900">文件与隐私怎么处理</h2>
                <p class="mt-2 text-sm text-slate-500">不同工具的运行位置不一样，但原则一致：能本地就不上传，必须上传就限时删除。</p>

                <div class="mt-6 grid gap-4 md:grid-cols-2">
                    <article class="rounded-xl border border-emerald-200/80 bg-white p-5">
                        <h3 class="text-sm font-semibold text-emerald-800">在浏览器里完成</h3>
                        <ul class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
                            <li>· 图片裁剪、证件照、格式转换、EXIF 查看等，常在本地 Canvas / WASM 中运行</li>
                            <li>· 不上传文件到服务器，适合敏感截图或个人素材</li>
                        </ul>
                    </article>
                    <article class="rounded-xl border border-indigo-200/80 bg-white p-5">
                        <h3 class="text-sm font-semibold text-indigo-800">在服务器上临时处理</h3>
                        <ul class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
                            <li>· 视频转码、批量压图等依赖 ffmpeg / cwebp 的任务</li>
                            <li>· 上传为处理所需，结果提供下载后删除临时文件</li>
                            <li>· 接口有限流，防止滥用影响整站稳定性</li>
                        </ul>
                    </article>
                </div>
            </section>

            <section class="mt-10" aria-labelledby="about-tech-heading">
                <h2 id="about-tech-heading" class="text-lg font-semibold text-slate-900">技术与日常维护</h2>
                <ul class="mt-4 space-y-2 text-sm leading-relaxed text-slate-600">
                    <li class="flex gap-2"><span class="text-indigo-400">—</span>后端 Laravel + Blade 渲染，前台以原生 ES Module 为主，样式使用 Tailwind，支持浅色 / 深色主题。</li>
                    <li class="flex gap-2"><span class="text-indigo-400">—</span>文章、分类、标签、单页、资源、热榜与收藏均在后台维护；本页主体结构固定，底部「站长补充」可在单页管理中编辑。</li>
                    <li class="flex gap-2"><span class="text-indigo-400">—</span>访问量等基础统计用于了解内容与排查异常，不采集正文、密码或私人文件内容。</li>
                </ul>
            </section>

            @if (trim(strip_tags((string) $page->content)) !== '')
                <section class="mt-10 border-t border-slate-200 pt-10" aria-labelledby="about-extra-heading">
                    <h2 id="about-extra-heading" class="text-lg font-semibold text-slate-900">站长补充</h2>
                    <p class="mt-1 text-sm text-slate-500">以下内容来自后台单页正文，可写联系方式、近况或声明。</p>
                    <div class="article-body mt-6 max-w-none rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                        {!! $page->renderedContent() !!}
                    </div>
                </section>
            @endif

            <x-blocks position="page_bottom" class="mt-10 space-y-4" />

            <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-6 text-sm">
                <a href="{{ route('home') }}" class="font-medium text-indigo-600 hover:underline">← 返回首页</a>
                <a href="{{ route('tools.index') }}" class="text-slate-500 transition hover:text-indigo-600">去工具箱看看 →</a>
            </div>
        </div>

        <aside class="space-y-6 lg:sticky lg:top-24">
            @include('blog.partials.profile-card', ['profile' => $profile, 'stats' => $stats])

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">其它单页</h2>
                <ul class="mt-4 space-y-1 text-sm">
                    @forelse ($pages as $item)
                        <li>
                            <a href="{{ $item->slug === 'about' ? route('about') : route('pages.show', $item) }}"
                               class="flex items-center justify-between rounded-lg px-3 py-2 transition {{ $item->slug === 'about' ? 'bg-indigo-50 font-medium text-indigo-600' : 'text-slate-600 hover:bg-slate-50 hover:text-indigo-600' }}">
                                <span>{{ $item->title }}</span>
                                @if ($item->show_in_nav)
                                    <span class="text-[11px] text-slate-400">导航</span>
                                @endif
                            </a>
                        </li>
                    @empty
                        <li class="px-3 text-slate-400">暂无单页</li>
                    @endforelse
                </ul>
            </div>

            @if ($recentPosts->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">最新文章</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($recentPosts as $post)
                            <li>
                                <a href="{{ route('posts.show', $post) }}" class="block leading-snug text-slate-600 transition hover:text-indigo-600">
                                    {{ $post->title }}
                                </a>
                                <span class="text-xs text-slate-400">{{ $post->published_at?->format('Y-m-d') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
@endsection