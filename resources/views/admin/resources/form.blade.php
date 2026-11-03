@extends('layouts.admin')

@php
    $isEdit = $resource->exists;
    $sourceType = old('source_type', $resource->source_type ?: 'file');
@endphp

@section('title', $isEdit ? '编辑资源' : '添加资源')
@section('heading', $isEdit ? '编辑资源' : '添加资源')
@section('subheading', $isEdit ? $resource->title : '本地文件分片上传（单文件 60 MB 内）或填写网盘地址，超大文件建议使用网盘')

@section('content')
    <form action="{{ $isEdit ? route('admin.resources.update', $resource) : route('admin.resources.store') }}" method="POST"
          enctype="multipart/form-data"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-slate-600">资源名称 <span class="text-rose-500">*</span></label>
                <input id="title" type="text" name="title" value="{{ old('title', $resource->title) }}" required
                       placeholder="例如：博客部署指南（PDF）"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-600">链接别名（slug）</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $resource->slug) }}" placeholder="留空则根据名称自动生成"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <p class="mt-1 text-xs text-slate-400">前台详情页：/resources/别名</p>
            </div>

            <div>
                <label for="source_type" class="mb-1.5 block text-sm font-medium text-slate-600">资源来源 <span class="text-rose-500">*</span></label>
                <select id="source_type" name="source_type" data-source-select
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    @foreach (\App\Models\Resource::SOURCE_TYPES as $value => $label)
                        <option value="{{ $value }}" @selected($sourceType === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            {{-- 本地文件 --}}
            <div data-source-panel="file"
                 data-chunk-upload
                 data-init-url="{{ route('admin.resources.uploads.store') }}"
                 data-max-bytes="{{ $maxSizeKb * 1024 }}"
                 class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                <label for="file" class="mb-1.5 block text-sm font-medium text-slate-600">
                    资源文件 {!! ($isEdit || $sourceType === 'netdisk') ? '' : '<span class="text-rose-500">*</span>' !!}
                </label>

                {{-- 选文件后由 admin.js 切片上传，成功后把上传号写进 upload_id；未启用 JS 时回退为整包直传 --}}
                <input id="file" type="file" name="file" data-file-input
                       class="w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:text-white">
                <input type="hidden" name="upload_id" data-upload-id value="{{ old('upload_id') }}">

                <div data-upload-progress class="mt-3 hidden">
                    <div class="h-1.5 overflow-hidden rounded-full bg-slate-200">
                        <div data-upload-bar class="h-full w-0 rounded-full bg-indigo-600 transition-all"></div>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between gap-2">
                        <p data-upload-text class="text-xs text-slate-500"></p>
                        <button type="button" data-upload-cancel class="hidden text-xs text-rose-500 hover:text-rose-600">取消上传</button>
                    </div>
                </div>

                <p data-file-name class="mt-1 hidden text-xs text-slate-500"></p>

                @if ($isEdit && $resource->hasLocalFile())
                    <div class="mt-3 rounded-xl bg-white px-4 py-3 text-xs leading-relaxed text-slate-500">
                        <p>当前文件：<span class="font-mono text-slate-700">{{ $resource->original_name }}</span></p>
                        <p class="mt-1">{{ $resource->humanSize() }} · 已获取 {{ $resource->downloads }} 次</p>
                        <p class="mt-1 text-slate-400">选择新文件会替换并删除旧文件；不选择则保留原文件。</p>
                    </div>
                @endif

                <p class="mt-1.5 text-xs text-slate-400">
                    单个文件上限 {{ round($maxSizeKb / 1024) }} MB。文件会按 2 MB 分片逐片上传，不受 php.ini 上传限制影响；
                    保存在非公开目录，下载时以附件形式下发。超过上限建议改用网盘链接。
                </p>

                @error('file')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
                @error('upload_id')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- 网盘链接 --}}
            <div data-source-panel="netdisk" class="space-y-4 rounded-2xl border border-sky-100 bg-sky-50/60 p-4">
                <p class="text-sm text-sky-700">大文件无需上传服务器，填写网盘分享地址即可，前台详情页会展示获取方式与提取码。</p>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="netdisk_provider" class="mb-1.5 block text-sm font-medium text-slate-600">网盘 <span class="text-rose-500">*</span></label>
                        <select id="netdisk_provider" name="netdisk_provider"
                                class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                            @foreach (\App\Models\Resource::NETDISK_PROVIDERS as $value => $label)
                                <option value="{{ $value }}" @selected(old('netdisk_provider', $resource->netdisk_provider) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('netdisk_provider')
                            <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="netdisk_code" class="mb-1.5 block text-sm font-medium text-slate-600">提取码</label>
                        <input id="netdisk_code" type="text" name="netdisk_code" value="{{ old('netdisk_code', $resource->netdisk_code) }}"
                               placeholder="例如：abcd，留空表示无需提取码"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    </div>
                </div>

                <div>
                    <label for="netdisk_url" class="mb-1.5 block text-sm font-medium text-slate-600">网盘地址 <span class="text-rose-500">*</span></label>
                    <input id="netdisk_url" type="text" name="netdisk_url" value="{{ old('netdisk_url', $resource->netdisk_url) }}"
                           placeholder="https://pan.baidu.com/s/xxxxxx"
                           class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-mono text-xs outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">需以 http:// 或 https:// 开头。</p>
                    @error('netdisk_url')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="size_label" class="mb-1.5 block text-sm font-medium text-slate-600">文件大小说明</label>
                        <input id="size_label" type="text" name="size_label" value="{{ old('size_label', $resource->size_label) }}"
                               placeholder="例如：2.4 GB / 12 个文件"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <p class="mt-1 text-xs text-slate-400">网盘资源无法自动读取大小，可手动填写。</p>
                    </div>

                    <div>
                        <label for="netdisk_tip" class="mb-1.5 block text-sm font-medium text-slate-600">注意事项</label>
                        <input id="netdisk_tip" type="text" name="netdisk_tip" value="{{ old('netdisk_tip', $resource->netdisk_tip) }}"
                               placeholder="例如：解压密码 blog2026"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    </div>
                </div>
            </div>

            <div>
                <label for="tags" class="mb-1.5 block text-sm font-medium text-slate-600">标签</label>
                <input id="tags" type="text" name="tags" list="resource-tag-options"
                       value="{{ old('tags', $isEdit ? $resource->tags->pluck('name')->implode(', ') : '') }}"
                       placeholder="多个标签用逗号分隔，例如：PDF, 部署, 文档"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <datalist id="resource-tag-options">
                    @foreach ($tagNames as $tagName)
                        <option value="{{ $tagName }}"></option>
                    @endforeach
                </datalist>
                <p class="mt-1 text-xs text-slate-400">输入不存在的名称会自动创建标签，前台「资源下载」页面可据此筛选。</p>
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">简介</label>
                <textarea id="description" name="description" rows="3" placeholder="一句话说明资源内容与适用场景，会显示在列表卡片上"
                          class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('description', $resource->description) }}</textarea>
            </div>

            <div>
                <label for="cover_file" class="mb-1.5 block text-sm font-medium text-slate-600">封面图</label>

                <div class="flex items-start gap-4">
                    <div class="grid h-32 w-24 shrink-0 place-items-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50">
                        @if ($resource->coverUrl())
                            <img src="{{ $resource->coverUrl() }}" alt="封面预览" class="h-full w-full object-cover">
                        @else
                            <span class="px-2 text-center text-xs text-slate-400">暂无封面</span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <input id="cover_file" type="file" name="cover_file" accept="image/*"
                               class="w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:text-white">
                        <input type="hidden" name="cover_image" value="{{ old('cover_image', $resource->cover_image) }}">
                        <p class="mt-1.5 text-xs text-slate-400">建议使用 3:4 竖版图（书籍封面效果最好），上传后会显示在资源卡片与详情页。</p>
                        @error('cover_file')
                            <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div>
                <label for="resource-content-editor" class="mb-1.5 block text-sm font-medium text-slate-600">资源介绍</label>

                <div id="resource-content-editor" data-placeholder="详细介绍资源内容、版本、安装步骤与注意事项…"
                     class="rich-editor overflow-hidden rounded-xl border border-slate-200 bg-white"></div>

                <input id="content" type="hidden" name="content"
                       data-rich-editor="#resource-content-editor"
                       value="{{ old('content', $resource->content) }}">

                <p class="mt-1.5 text-xs text-slate-400">会显示在前台详情页「资源介绍」区域，支持标题、列表、代码块、图片等。</p>
            </div>
        </div>

        <aside class="space-y-5">
            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div>
                    <label for="status" class="mb-1.5 block text-sm font-medium text-slate-600">状态</label>
                    <select id="status" name="status"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        @foreach (\App\Models\Resource::STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $resource->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">下架后前台不可见，链接返回 404。</p>
                </div>

                <div>
                    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-slate-600">排序</label>
                    <input id="sort_order" type="number" name="sort_order" min="0" max="999"
                           value="{{ old('sort_order', $resource->sort_order ?? 0) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">数值越小越靠前。</p>
                </div>
            </div>

            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '保存资源' }}
                </button>
                <a href="{{ route('admin.resources.index') }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回列表
                </a>

                @if ($isEdit)
                    <a href="{{ route('resources.show', $resource) }}" target="_blank"
                       class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                        前台详情页 ↗
                    </a>

                    @if (! $resource->isNetdisk())
                        <a href="{{ route('admin.resources.download', $resource) }}"
                           class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                            下载当前文件
                        </a>
                    @endif

                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>来源：{{ $resource->sourceLabel() }}</p>
                        <p class="mt-0.5">创建：{{ $resource->created_at?->format('Y-m-d H:i') }}</p>
                        <p>更新：{{ $resource->updated_at?->format('Y-m-d H:i') }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </form>
@endsection
