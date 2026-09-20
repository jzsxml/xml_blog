@extends('layouts.site')

@section('title', $category->name)

@section('content')
    <nav class="mb-4 flex items-center gap-2 text-sm text-slate-400">
        <a href="{{ route('home') }}" class="hover:text-indigo-600">首页</a>
        <span>/</span>
        <span>分类</span>
    </nav>

    <header class="mb-8 rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-slate-900">{{ $category->name }}</h1>
        @if ($category->description)
            <p class="mt-2 text-sm text-slate-500">{{ $category->description }}</p>
        @endif
        <p class="mt-3 text-sm text-slate-400">共 {{ $posts->total() }} 篇文章</p>
    </header>

    @if ($posts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <p class="text-slate-500">该分类下还没有文章。</p>
            <a href="{{ route('home') }}" class="mt-3 inline-block text-sm font-medium text-indigo-600 hover:underline">去看看其他文章</a>
        </div>
    @else
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($posts as $post)
                @include('blog.partials.post-card', ['post' => $post])
            @endforeach
        </div>

        <div class="mt-10">
            {{ $posts->links() }}
        </div>
    @endif
@endsection
