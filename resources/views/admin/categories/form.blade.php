@extends('layouts.admin')

@php
    $isEdit = $category->exists;
@endphp

@section('title', $isEdit ? '编辑分类' : '新建分类')
@section('heading', $isEdit ? '编辑分类' : '新建分类')
@section('subheading', '分类用于组织文章列表')

@section('content')
    <form action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST"
          class="max-w-xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div>
            <label for="name" class="mb-1.5 block text-sm font-medium text-slate-600">名称 <span class="text-rose-500">*</span></label>
            <input id="name" type="text" name="name" value="{{ old('name', $category->name) }}" required
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
        </div>

        <div>
            <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-600">链接别名（slug）</label>
            <input id="slug" type="text" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="留空则根据名称自动生成"
                   class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-indigo-100">
        </div>

        <div>
            <label for="parent_id" class="mb-1.5 block text-sm font-medium text-slate-600">上级分类</label>
            <select id="parent_id" name="parent_id"
                    class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-indigo-100">
                <option value="">顶级分类</option>
                @foreach ($nodes as $node)
                    <option value="{{ $node['category']->id }}" @selected((int) old('parent_id', $category->parent_id) === $node['category']->id)>
                        {{ str_repeat('　', $node['depth']) }}{{ $node['depth'] > 0 ? '└ ' : '' }}{{ $node['category']->name }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-400">下拉中不会出现自己与自己的子分类，避免层级成环。</p>
        </div>

        <div>
            <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">描述</label>
            <textarea id="description" name="description" rows="4"
                      class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('description', $category->description) }}</textarea>
        </div>

        <div class="flex items-center gap-3 pt-1">
            <button type="submit"
                    class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                {{ $isEdit ? '保存修改' : '创建分类' }}
            </button>
            <a href="{{ route('admin.categories.index') }}"
               class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                返回列表
            </a>
        </div>
    </form>
@endsection
