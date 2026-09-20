@extends('layouts.admin')

@php
    $isEdit = $item->exists;
@endphp

@section('title', $isEdit ? '编辑条目' : '添加条目')
@section('heading', $isEdit ? '编辑条目' : '添加条目')
@section('subheading', $isEdit ? $item->title : '手工添加一条榜单内容，采集接入后可由程序写入')

@section('content')
    <form action="{{ $isEdit ? route('admin.hot-items.update', $item) : route('admin.hot-items.store') }}" method="POST"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="platform_id" class="mb-1.5 block text-sm font-medium text-slate-600">所属平台 <span class="text-rose-500">*</span></label>
                    <select id="platform_id" name="platform_id" required
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <option value="">请选择平台</option>
                        @foreach ($platforms as $platform)
                            <option value="{{ $platform->id }}" @selected((int) old('platform_id', $item->platform_id) === $platform->id)>{{ $platform->name }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">
                        没有需要的平台？先到
                        <a href="{{ route('admin.hot-platforms.create') }}" class="font-medium text-indigo-600 hover:underline">热榜管理</a>
                        添加。
                    </p>
                    @error('platform_id')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="rank" class="mb-1.5 block text-sm font-medium text-slate-600">排名 <span class="text-rose-500">*</span></label>
                    <input id="rank" type="number" name="rank" min="1" max="999" required
                           value="{{ old('rank', $item->rank ?: 1) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">同一平台内按排名升序展示，1 会高亮显示。</p>
                    @error('rank')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-slate-600">标题 <span class="text-rose-500">*</span></label>
                <input id="title" type="text" name="title" value="{{ old('title', $item->title) }}" required
                       placeholder="例如：多地迎来今年首场降雪"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                @error('title')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="url" class="mb-1.5 block text-sm font-medium text-slate-600">链接</label>
                <input id="url" type="text" name="url" value="{{ old('url', $item->url) }}"
                       placeholder="https://www.baidu.com/s?wd=..."
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono text-xs outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <p class="mt-1 text-xs text-slate-400">留空时前台只展示标题文本，不生成跳转。</p>
                @error('url')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="hot_value" class="mb-1.5 block text-sm font-medium text-slate-600">热度值</label>
                    <input id="hot_value" type="text" name="hot_value" value="{{ old('hot_value', $item->hot_value) }}"
                           placeholder="例如：328.6 万 / 1.2 亿"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">按原样展示，可带单位。</p>
                </div>

                <div>
                    <label for="label" class="mb-1.5 block text-sm font-medium text-slate-600">热度标签</label>
                    <select id="label" name="label"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <option value="">无</option>
                        @foreach (\App\Models\HotItem::LABELS as $value => $text)
                            <option value="{{ $value }}" @selected(old('label', $item->label) === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">摘要</label>
                <textarea id="description" name="description" rows="3"
                          placeholder="可选：一句话补充说明，会显示在标题下方"
                          class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('description', $item->description) }}</textarea>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                <p class="text-sm font-medium text-slate-600">采集预留字段</p>
                <p class="mt-1 text-xs text-slate-400">接入自动采集后由程序写入；手工维护时可以留空。</p>

                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="external_id" class="mb-1.5 block text-xs font-medium text-slate-500">平台条目 ID</label>
                        <input id="external_id" type="text" name="external_id" value="{{ old('external_id', $item->external_id) }}"
                               placeholder="平台侧唯一标识"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-xs outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <p class="mt-1 text-xs text-slate-400">同一平台内唯一，用于采集去重。</p>
                        @error('external_id')
                            <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="fetched_at" class="mb-1.5 block text-xs font-medium text-slate-500">抓取时间</label>
                        <input id="fetched_at" type="datetime-local" name="fetched_at"
                               value="{{ old('fetched_at', $item->fetched_at?->format('Y-m-d\TH:i')) }}"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    </div>
                </div>
            </div>
        </div>

        <aside class="space-y-5">
            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '保存条目' }}
                </button>
                <a href="{{ route('admin.hot-items.index', array_filter(['platform' => $item->platform_id])) }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回条目列表
                </a>

                @if ($isEdit)
                    @if ($item->platform)
                        <a href="{{ $item->platform->url() }}" target="_blank"
                           class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                            前台榜单页 ↗
                        </a>
                    @endif

                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>创建：{{ $item->created_at?->format('Y-m-d H:i') }}</p>
                        <p>更新：{{ $item->updated_at?->format('Y-m-d H:i') }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </form>
@endsection
