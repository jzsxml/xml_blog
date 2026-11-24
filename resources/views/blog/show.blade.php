@extends('layouts.site')

@section('title', $post->title)
@section('description', $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 120))

@section('content')
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <article class="min-w-0">
            <x-seo.breadcrumbs :items="array_filter([
                ['name' => '首页', 'url' => route('home')],
                ['name' => '文章栏目', 'url' => route('posts.index')],
                $post->category
                    ? ['name' => $post->category->name, 'url' => route('categories.show', $post->category)]
                    : null,
                ['name' => $post->title],
            ])" />

            <h1 class="text-3xl font-bold leading-tight text-slate-900 sm:text-4xl">{{ $post->title }}</h1>

            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-slate-500">
                <span>作者：{{ $post->author?->name ?? '匿名' }}</span>
                <span>发布于 {{ $post->published_at?->format('Y-m-d') }}</span>
                <span>{{ $post->views }} 次阅读</span>
            </div>

            @if ($post->tags->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-1.5">
                    @foreach ($post->tags as $tag)
                        <a href="{{ route('tags.show', $tag) }}"
                           class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                            #{{ $tag->name }}
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="mt-8 h-52 overflow-hidden rounded-2xl bg-gradient-to-br from-indigo-500 via-violet-500 to-sky-400 sm:h-64">
                @if ($post->coverUrl())
                    {{-- 首屏 LCP：宽高写死让浏览器提前占位，fetchpriority 让它优先于其它资源 --}}
                    <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}"
                         width="1200" height="675" decoding="async" fetchpriority="high"
                         class="h-full w-full object-cover">
                @endif
            </div>

            <x-blocks position="post_top" class="mt-8 space-y-4" />

            @if ($post->excerpt)
                <p class="mt-8 border-l-4 border-indigo-200 bg-indigo-50/60 px-5 py-4 text-slate-600">
                    {{ $post->excerpt }}
                </p>
            @endif

            <div class="article-body mt-8 max-w-none">
                {!! $post->renderedContent() !!}
            </div>

            <x-blocks position="post_bottom" class="mt-10 space-y-4" />

            <div class="mt-10 flex items-center justify-between border-t border-slate-200 pt-6">
                <a href="{{ route('posts.index') }}" class="text-sm font-medium text-indigo-600 hover:underline">← 返回文章栏目</a>
            </div>
        </article>

        <aside class="space-y-6">
            <x-blocks position="post_sidebar" class="space-y-4" />

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">分类</h2>
                <ul class="mt-4 space-y-1 text-sm">
                    @forelse ($categories as $node)
                        <li>
                            <a href="{{ route('categories.show', $node['category']) }}"
                               class="flex items-center justify-between rounded-lg py-2 pr-3 text-slate-600 transition hover:bg-slate-50 hover:text-indigo-600 {{ $post->category_id === $node['category']->id ? 'bg-indigo-50 font-medium text-indigo-600' : '' }}"
                               style="padding-left: {{ 0.75 + $node['depth'] * 1 }}rem">
                                <span>{{ $node['depth'] > 0 ? '└ ' : '' }}{{ $node['category']->name }}</span>
                                <span class="text-xs text-slate-400">{{ $node['posts_total'] }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-3 text-slate-400">暂无分类</li>
                    @endforelse
                </ul>
            </div>

            @if ($tags->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">标签</h2>
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($tags as $tag)
                            <a href="{{ route('tags.show', $tag) }}"
                               class="rounded-full px-2.5 py-1 text-xs transition {{ $post->tags->contains('id', $tag->id) ? 'bg-indigo-600 font-medium text-white' : 'bg-slate-100 text-slate-500 hover:bg-indigo-50 hover:text-indigo-600' }}">
                                {{ $tag->name }}
                                <span class="ml-0.5 text-[10px] opacity-70">{{ $tag->posts_count }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($related->isNotEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">相关文章</h2>
                    <ul class="mt-4 space-y-3 text-sm">
                        @foreach ($related as $item)
                            <li>
                                <a href="{{ route('posts.show', $item) }}" class="block leading-snug text-slate-600 transition hover:text-indigo-600">
                                    {{ $item->title }}
                                </a>
                                <span class="text-xs text-slate-400">{{ $item->published_at?->format('Y-m-d') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </aside>
    </div>
@endsection
