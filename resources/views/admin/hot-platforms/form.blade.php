@extends('layouts.admin')

@php
    $isEdit = $platform->exists;
@endphp

@section('title', $isEdit ? '编辑热榜平台' : '添加热榜平台')
@section('heading', $isEdit ? '编辑热榜平台' : '添加热榜平台')
@section('subheading', $isEdit ? $platform->name : '例如：百度热榜、知乎热榜、抖音热榜、B 站热榜')

@section('content')
    <form action="{{ $isEdit ? route('admin.hot-platforms.update', $platform) : route('admin.hot-platforms.store') }}" method="POST"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-600">平台名称 <span class="text-rose-500">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name', $platform->name) }}" required
                           placeholder="例如：百度热榜"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    @error('name')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-600">平台标识 <span class="text-rose-500">*</span></label>
                    <input id="slug" type="text" name="slug" value="{{ old('slug', $platform->slug) }}" required
                           placeholder="例如：baidu"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">用于前台地址：/hot/标识，只能包含字母、数字、- 和 _。</p>
                    @error('slug')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="icon" class="mb-1.5 block text-sm font-medium text-slate-600">图标</label>
                    <input id="icon" type="text" name="icon" value="{{ old('icon', $platform->icon) }}"
                           placeholder="一个汉字或 emoji，留空取名称首字"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                </div>

                <div>
                    <label for="color" class="mb-1.5 block text-sm font-medium text-slate-600">图标配色</label>
                    <select id="color" name="color"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <option value="">默认（靛紫）</option>
                        @foreach (\App\Models\HotPlatform::COLORS as $value => $label)
                            <option value="{{ $value }}" @selected(old('color', $platform->color) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="source_url" class="mb-1.5 block text-sm font-medium text-slate-600">榜单来源地址</label>
                <input id="source_url" type="text" name="source_url" value="{{ old('source_url', $platform->source_url) }}"
                       placeholder="https://top.baidu.com/board?tab=realtime"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono text-xs outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <p class="mt-1 text-xs text-slate-400">为后续自动采集预留：记录该平台榜单页地址，前台会作为「数据来源」展示。</p>
                @error('source_url')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">平台说明</label>
                <textarea id="description" name="description" rows="3"
                          placeholder="一句话说明这个榜单的内容侧重，会显示在前台平台卡片上"
                          class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('description', $platform->description) }}</textarea>
            </div>
        </div>

        <aside class="space-y-5">
            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <label for="is_enabled" class="mb-1.5 block text-sm font-medium text-slate-600">状态</label>
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm text-slate-600">
                        <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $platform->is_enabled))
                               class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                        在前台热榜页展示
                    </label>
                    <p class="mt-1 text-xs text-slate-400">停用后前台不展示，已添加的条目会保留。</p>
                </div>

                <div>
                    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-slate-600">排序</label>
                    <input id="sort_order" type="number" name="sort_order" min="0" max="999"
                           value="{{ old('sort_order', $platform->sort_order ?? 0) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">数值越小越靠前。</p>
                </div>
            </div>

            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '保存平台' }}
                </button>
                <a href="{{ route('admin.hot-platforms.index') }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回平台列表
                </a>

                @if ($isEdit)
                    <a href="{{ route('admin.hot-items.index', ['platform' => $platform->id]) }}"
                       class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        管理该平台条目
                    </a>
                    <a href="{{ $platform->url() }}" target="_blank"
                       class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        前台榜单页 ↗
                    </a>

                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>条目数：{{ $platform->items()->count() }}</p>
                        <p class="mt-0.5">最近同步：{{ $platform->synced_at?->format('Y-m-d H:i') ?? '尚未同步' }}</p>
                        <p>创建：{{ $platform->created_at?->format('Y-m-d H:i') }}</p>
                        <p>更新：{{ $platform->updated_at?->format('Y-m-d H:i') }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </form>
@endsection
