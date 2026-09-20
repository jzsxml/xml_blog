@extends('layouts.admin')

@php
    $isEdit = $tag->exists;
@endphp

@section('title', $isEdit ? '编辑标签' : '新建标签')
@section('heading', $isEdit ? '编辑标签' : '新建标签')
@section('subheading', $isEdit ? $tag->name : '标签可在编辑文章时直接输入创建')

@section('content')
    <form action="{{ $isEdit ? route('admin.tags.update', $tag) : route('admin.tags.store') }}" method="POST"
          class="max-w-xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-600">名称 <span class="text-rose-500">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name', $tag->name) }}" required maxlength="50"
                   placeholder="例如：Laravel"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
        </div>

        <div>
            <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-600">标识（slug）</label>
            <input id="slug" type="text" name="slug" value="{{ old('slug', $tag->slug) }}"
                   placeholder="留空则根据名称自动生成，中文会自动转为拼音"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            <p class="mt-1 text-xs text-slate-400">前台地址：/tags/标识</p>
        </div>

        @if ($isEdit)
            <p class="rounded-xl bg-slate-50 px-4 py-3 text-xs text-slate-500">
                当前关联文章 {{ $tag->posts_count ?? $tag->posts()->count() }} 篇。
            </p>
        @endif

        <div class="flex items-center gap-3 pt-1">
            <button type="submit"
                    class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                {{ $isEdit ? '保存修改' : '创建标签' }}
            </button>
            <a href="{{ route('admin.tags.index') }}"
               class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                返回列表
            </a>
        </div>
    </form>
@endsection
