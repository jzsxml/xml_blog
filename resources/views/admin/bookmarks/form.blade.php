@extends('layouts.admin')

@php
    $isEdit = $bookmark->exists;
@endphp

@section('title', $isEdit ? '编辑收藏' : '添加收藏')
@section('heading', $isEdit ? '编辑收藏' : '添加收藏')
@section('subheading', $isEdit ? $bookmark->title : '填写名称与网址，可用标签归类')

@section('content')
    <form action="{{ $isEdit ? route('admin.bookmarks.update', $bookmark) : route('admin.bookmarks.store') }}" method="POST"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-slate-600">名称 <span class="text-rose-500">*</span></label>
                <input id="title" type="text" name="title" value="{{ old('title', $bookmark->title) }}" required
                       placeholder="例如：Laravel 官方文档"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                @error('title')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="url" class="mb-1.5 block text-sm font-medium text-slate-600">网址 <span class="text-rose-500">*</span></label>
                <input id="url" type="text" name="url" value="{{ old('url', $bookmark->url) }}" required
                       placeholder="https://laravel.com/docs"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <p class="mt-1 text-xs text-slate-400">需以 http:// 或 https:// 开头，前台点击后会在新窗口打开。</p>
                @error('url')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">简介</label>
                <textarea id="description" name="description" rows="3"
                          placeholder="一句话说明这个站点的用途，会显示在收藏卡片上"
                          class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('description', $bookmark->description) }}</textarea>
            </div>

            <div>
                <label for="icon" class="mb-1.5 block text-sm font-medium text-slate-600">图标</label>
                <input id="icon" type="text" name="icon" value="{{ old('icon', $bookmark->icon) }}"
                       placeholder="可填一个 emoji 或字母，留空自动使用域名首字母"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <p class="mt-1 text-xs text-slate-400">例如 <span class="font-mono">📘</span>、<span class="font-mono">L</span>；底色会根据域名自动生成。</p>
            </div>

            <div>
                <label for="tags" class="mb-1.5 block text-sm font-medium text-slate-600">标签</label>
                <input id="tags" type="text" name="tags" list="bookmark-tag-options"
                       value="{{ old('tags', $isEdit ? $bookmark->tags->pluck('name')->implode(', ') : '') }}"
                       placeholder="多个标签用逗号分隔，例如：Laravel, 文档"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <datalist id="bookmark-tag-options">
                    @foreach ($tagNames as $tagName)
                        <option value="{{ $tagName }}"></option>
                    @endforeach
                </datalist>
                <p class="mt-1 text-xs text-slate-400">输入不存在的名称会自动创建标签，前台「收藏夹」页面可据此筛选。</p>
            </div>
        </div>

        <aside class="space-y-5">
            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-slate-600">状态</label>
                    <select id="status" name="status"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        @foreach (\App\Models\Bookmark::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $bookmark->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">隐藏后前台不可见。</p>
                </div>

                <div>
                    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-slate-600">排序</label>
                    <input id="sort_order" type="number" name="sort_order" min="0" max="999"
                           value="{{ old('sort_order', $bookmark->sort_order ?? 0) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">数值越小越靠前。</p>
                </div>
            </div>

            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '保存收藏' }}
                </button>
                <a href="{{ route('admin.bookmarks.index') }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回列表
                </a>

                @if ($isEdit)
                    <a href="{{ route('bookmarks.index') }}" target="_blank"
                       class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        前台收藏夹 ↗
                    </a>

                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>访问次数：{{ $bookmark->clicks }}</p>
                        <p class="mt-0.5">创建：{{ $bookmark->created_at?->format('Y-m-d H:i') }}</p>
                        <p>更新：{{ $bookmark->updated_at?->format('Y-m-d H:i') }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </form>
@endsection
