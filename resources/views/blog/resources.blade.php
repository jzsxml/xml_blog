@extends('layouts.site')

@section('title', '资源下载')
@section('description', '博客整理的可下载资源：使用文档、配置示例、压缩包与安装程序，小文件本站直链下载，大文件提供网盘地址。')

@push('vite')
    @vite('resources/js/blog-resources.js')
@endpush

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $resources])

    @php
        $typeColors = [
            'pdf' => 'from-rose-500 to-orange-500',
            'archive' => 'from-amber-500 to-yellow-500',
            'app' => 'from-indigo-500 to-violet-500',
            'doc' => 'from-emerald-500 to-teal-500',
            'text' => 'from-slate-500 to-slate-700',
            'media' => 'from-violet-500 to-fuchsia-500',
            'netdisk' => 'from-sky-500 to-blue-500',
            'other' => 'from-slate-400 to-slate-600',
        ];
    @endphp

    <header class="relative isolate mb-8 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-900 px-6 py-10 text-white sm:px-10">
        {{-- 流光掠过粒子：纯装饰动效，逻辑见 resources/js/blog-resources.js --}}
        <canvas data-resources-particles aria-hidden="true" class="pointer-events-none absolute inset-0 h-full w-full"></canvas>

        {{-- 光晕底衬：右侧的靛蓝热区暗示「速度源」 --}}
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -right-10 h-64 w-64 rounded-full bg-indigo-500/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -bottom-28 left-1/4 h-56 w-56 rounded-full bg-cyan-400/15 blur-3xl"></div>

        <div class="relative z-10">
            <div class="flex flex-wrap items-center gap-3">
                <p class="text-sm font-medium uppercase tracking-widest text-indigo-200">Downloads</p>

                <span class="inline-flex items-center gap-1.5 rounded-full border border-indigo-300/30 bg-indigo-500/15 px-2.5 py-1 text-[11px] font-medium text-indigo-100 backdrop-blur">
                    <svg aria-hidden="true" class="h-3 w-3 text-indigo-200" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M13 2 3 14h7l-1 8 10-12h-7l1-8z"/>
                    </svg>
                    高速获取
                    <span class="text-indigo-200/80">直链 + 网盘</span>
                </span>
            </div>

            <h1 class="mt-3 text-3xl font-bold sm:text-4xl">资源下载</h1>

            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
                小文件由本站直链提供，大型软件、素材包等直接给出网盘地址，不必等待服务器上传。
                当前共 {{ $resources->total() }} 个资源，其中网盘资源 {{ $netdiskCount }} 个，累计获取 {{ $totalDownloads }} 次。
            </p>

            <form action="{{ route('resources.index') }}" method="GET" class="mt-8 flex max-w-xl gap-2">
                <input type="search" name="q" value="{{ $search }}" placeholder="搜索资源名称或文件名…"
                       class="w-full rounded-xl border-0 bg-white px-4 py-3 text-sm text-slate-700 shadow-sm outline-none ring-1 ring-white/40 placeholder:text-slate-400 focus:ring-2 focus:ring-white">
                @if ($activeType)
                    <input type="hidden" name="type" value="{{ $activeType }}">
                @endif
                @if ($activeTag)
                    <input type="hidden" name="tag" value="{{ $activeTag->slug }}">
                @endif
                <button type="submit"
                        class="shrink-0 rounded-xl bg-slate-900/85 px-5 py-3 text-sm font-medium text-white transition hover:bg-slate-900">
                    搜索
                </button>
            </form>
        </div>
    </header>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <a href="{{ route('resources.index', array_filter(['q' => $search, 'tag' => $activeTag?->slug])) }}"
           class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeType ? 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' : 'border-indigo-600 bg-indigo-600 text-white' }}">
            全部
            <span class="ml-1 text-xs opacity-70">{{ array_sum($typeCounts) }}</span>
        </a>

        @foreach (\App\Models\Resource::TYPE_GROUPS as $key => $label)
            @if (($typeCounts[$key] ?? 0) > 0)
                <a href="{{ route('resources.index', array_filter(['type' => $key, 'q' => $search, 'tag' => $activeTag?->slug])) }}"
                   class="rounded-full border px-3.5 py-1.5 text-sm font-medium transition {{ $activeType === $key ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                    {{ $label }}
                    <span class="ml-1 text-xs opacity-70">{{ $typeCounts[$key] }}</span>
                </a>
            @endif
        @endforeach
    </div>

    @if ($tags->isNotEmpty())
        <div class="mb-6 flex flex-wrap items-center gap-2">
            <span class="mr-0.5 text-xs font-semibold uppercase tracking-wider text-slate-400">标签</span>

            <a href="{{ route('resources.index', array_filter(['type' => $activeType, 'q' => $search])) }}"
               class="rounded-full border px-3 py-1 text-xs font-medium transition {{ $activeTag ? 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' : 'border-indigo-600 bg-indigo-600 text-white' }}">
                全部标签
            </a>

            @foreach ($tags as $tag)
                <a href="{{ route('resources.index', array_filter(['tag' => $tag->slug, 'type' => $activeType, 'q' => $search])) }}"
                   class="rounded-full border px-3 py-1 text-xs font-medium transition {{ $activeTag?->id === $tag->id ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300' }}">
                    {{ $tag->name }}
                    <span class="ml-0.5 opacity-70">{{ $tag->resources_count }}</span>
                </a>
            @endforeach
        </div>
    @endif

    @if ($activeTag)
        <p class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <span>正在查看标签「<span class="font-medium text-slate-700">{{ $activeTag->name }}</span>」下的资源，共 {{ $resources->total() }} 个。</span>
            <a href="{{ route('resources.index', array_filter(['type' => $activeType, 'q' => $search])) }}"
               class="font-medium text-indigo-600 hover:underline">清除标签筛选</a>
        </p>
    @endif

    @if ($resources->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">没有找到符合条件的资源。</p>
            <a href="{{ route('resources.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">查看全部资源</a>
        </div>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($resources as $resource)
                <article class="flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                    @if ($resource->coverUrl())
                        <a href="{{ $resource->detailUrl() }}" tabindex="-1" aria-hidden="true"
                           class="mb-4 block h-40 shrink-0 overflow-hidden rounded-xl bg-slate-100">
                            <img src="{{ $resource->coverUrl() }}" alt="" width="300" height="400"
                                 loading="lazy" decoding="async" class="h-full w-full object-cover">
                        </a>
                    @endif

                    <div class="flex items-start gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $typeColors[$resource->typeKey()] ?? $typeColors['other'] }} text-[11px] font-bold text-white">
                            {{ $resource->iconLabel() }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <h2 class="text-base font-semibold leading-snug text-slate-900">
                                <a href="{{ $resource->detailUrl() }}" class="transition hover:text-indigo-600">{{ $resource->title }}</a>
                            </h2>
                            <p class="mt-0.5 truncate font-mono text-xs text-slate-400">
                                {{ $resource->original_name ?: $resource->providerLabel() }}
                            </p>
                        </div>
                    </div>

                    <p class="mt-3 flex-1 text-sm leading-relaxed text-slate-500">
                        {{ $resource->description ?: '暂无简介' }}
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-slate-400">
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-500">{{ $resource->typeLabel() }}</span>
                        <span class="rounded-full px-2 py-0.5 {{ $resource->isNetdisk() ? 'bg-sky-50 text-sky-600' : 'bg-emerald-50 text-emerald-600' }}">
                            {{ $resource->isNetdisk() ? $resource->providerLabel() : '本站直链' }}
                        </span>
                        <span>{{ $resource->sizeText() }}</span>
                        <span>·</span>
                        <span>{{ $resource->downloads }} 次</span>
                    </div>

                    @if ($resource->tags->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($resource->tags as $tag)
                                <a href="{{ route('resources.index', ['tag' => $tag->slug]) }}"
                                   class="rounded-full bg-indigo-50 px-2.5 py-1 text-[11px] font-medium text-indigo-600 transition hover:bg-indigo-100">
                                    #{{ $tag->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ $resource->detailUrl() }}" class="tool-btn flex-1">查看详情</a>

                        @if (! $resource->isNetdisk())
                            <a href="{{ $resource->downloadUrl() }}" rel="nofollow" class="tool-btn-ghost">直接下载</a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-10">
            {{ $resources->links() }}
        </div>
    @endif

    <section class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 text-sm leading-relaxed text-slate-500">
        <h2 class="text-base font-semibold text-slate-900">下载说明</h2>
        <ul class="mt-3 space-y-1.5">
            <li>· 网盘资源会跳转到第三方网盘页面，请使用页面提供的提取码获取；链接失效欢迎反馈，我们会尽快更新。</li>
            <li>· 若资源无法下载或内容有误，欢迎通过「关于我们」页面反馈。</li>
        </ul>
    </section>
@endsection
