@extends('layouts.admin')

@php
    $isEdit = $page->exists;
@endphp

@section('title', $isEdit ? '编辑单页' : '新建单页')
@section('heading', $isEdit ? '编辑单页' : '新建单页')
@section('subheading', $isEdit ? $page->title : '填写内容后保存，可在前台 /p/{别名} 访问')

@section('content')
    <form action="{{ $isEdit ? route('admin.pages.update', $page) : route('admin.pages.store') }}" method="POST"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-slate-600">标题 <span class="text-rose-500">*</span></label>
                <input id="title" type="text" name="title" value="{{ old('title', $page->title) }}" required
                       placeholder="例如：关于我们"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-600">链接别名（slug）</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $page->slug) }}"
                       placeholder="留空则根据标题自动生成，填写 about 可对应前台 /about"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">描述</label>
                <textarea id="description" name="description" rows="2"
                          placeholder="用于页面摘要与搜索引擎描述"
                          class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('description', $page->description) }}</textarea>
            </div>

            <div>
                <label for="page-content-editor" class="mb-1.5 block text-sm font-medium text-slate-600">正文 <span class="text-rose-500">*</span></label>

                <div id="page-content-editor" data-placeholder="开始编写单页内容…"
                     class="rich-editor overflow-hidden rounded-xl border border-slate-200 bg-white"></div>

                <input id="content" type="hidden" name="content"
                       data-rich-editor="#page-content-editor"
                       value="{{ old('content', $page->content) }}">

                @error('content')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @else
                    <p class="mt-1.5 text-xs text-slate-400">支持标题、加粗、列表、引用、代码块、链接与图片，保存时自动转换为 HTML。</p>
                @enderror
            </div>
        </div>

        <aside class="space-y-5">
            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-slate-600">状态</label>
                    <select id="status" name="status"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        @foreach (\App\Models\Page::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $page->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">草稿状态下前台访问返回 404。</p>
                </div>

                <div>
                    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-slate-600">排序</label>
                    <input id="sort_order" type="number" name="sort_order" min="0" max="999"
                           value="{{ old('sort_order', $page->sort_order ?? 0) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">数值越小越靠前，用于前台导航与单页列表。</p>
                </div>

                <label class="flex items-start gap-2.5 rounded-xl bg-slate-50 px-3.5 py-3 text-sm text-slate-600">
                    <input id="show_in_nav" type="checkbox" name="show_in_nav" value="1"
                           @checked(old('show_in_nav', $page->show_in_nav))
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                    <span>
                        显示在前台导航
                        <span class="mt-0.5 block text-xs text-slate-400">勾选后会出现在站点顶部导航中。</span>
                    </span>
                </label>
            </div>

            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '创建单页' }}
                </button>
                <a href="{{ route('admin.pages.index') }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回列表
                </a>

                @if ($isEdit && $page->isPublished())
                    <a href="{{ route('pages.show', $page) }}" target="_blank"
                       class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        前台预览 ↗
                    </a>
                @endif

                @if ($isEdit)
                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>创建时间：{{ $page->created_at?->format('Y-m-d H:i') }}</p>
                        <p>更新时间：{{ $page->updated_at?->format('Y-m-d H:i') }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </form>
@endsection
