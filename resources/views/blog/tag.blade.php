@extends('layouts.site')

@section('title', '标签：' . $tag->name)
@section('description', '与「' . $tag->name . '」相关的全部文章。')

@section('content')
    @include('blog.partials.pagination-links', ['paginator' => $posts])

    <x-seo.breadcrumbs :items="[
        ['name' => '首页', 'url' => route('home')],
        ['name' => '文章栏目', 'url' => route('posts.index')],
        ['name' => '标签'],
        ['name' => $tag->name],
    ]" />

    <header class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-slate-900">
            <span class="text-slate-400">#</span>{{ $tag->name }}
        </h1>
        <p class="mt-3 text-sm text-slate-400">共 {{ $posts->total() }} 篇相关文章</p>

        @if ($tags->isNotEmpty())
            <div class="mt-5 border-t border-slate-100 pt-4">
                <p class="tool-label mb-0">全部标签</p>
                <div class="mt-2.5 flex flex-wrap gap-1.5">
                    @foreach ($tags as $item)
                        <a href="{{ route('tags.show', $item) }}"
                           class="rounded-full px-2.5 py-1 text-xs transition {{ $item->id === $tag->id ? 'bg-indigo-600 font-medium text-white' : 'bg-slate-100 text-slate-500 hover:bg-indigo-50 hover:text-indigo-600' }}">
                            {{ $item->name }}
                            <span class="ml-0.5 text-[10px] opacity-70">{{ $item->posts_count }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </header>

    @if ($posts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">该标签下还没有文章。</p>
            <a href="{{ route('posts.index') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">去看看其他文章</a>
        </div>
    @else
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
            <div class="min-w-0">
                <h2 class="text-lg font-semibold text-slate-900">相关文章</h2>
                <p class="mt-0.5 text-sm tabular-nums text-slate-400">共 {{ $posts->total() }} 篇</p>
            </div>
            @include('blog.partials.post-list-view-toggle')
        </div>

        @include('blog.partials.post-list-dual', ['posts' => $posts, 'showCategory' => true])

        <div class="mt-10">
            {{ $posts->links() }}
        </div>
    @endif
@endsection
