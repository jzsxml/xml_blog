@extends('layouts.admin')

@php
    $isEdit = $post->exists;
@endphp

@section('title', $isEdit ? '编辑文章' : '新建文章')
@section('heading', $isEdit ? '编辑文章' : '新建文章')
@section('subheading', $isEdit ? $post->title : '填写内容后保存，可先存为草稿')

@section('content')
    <form action="{{ $isEdit ? route('admin.posts.update', $post) : route('admin.posts.store') }}" method="POST"
          enctype="multipart/form-data"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div>
                <label for="title" class="mb-1.5 block text-sm font-medium text-slate-600">标题 <span class="text-rose-500">*</span></label>
                <input id="title" type="text" name="title" value="{{ old('title', $post->title) }}" required
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-600">链接别名（slug）</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $post->slug) }}" placeholder="留空则根据标题自动生成"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>

            <div>
                <label for="excerpt" class="mb-1.5 block text-sm font-medium text-slate-600">摘要</label>
                <textarea id="excerpt" name="excerpt" rows="3" placeholder="用于列表页展示的简短介绍"
                          class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('excerpt', $post->excerpt) }}</textarea>
            </div>

            <div>
                <label for="content-editor" class="mb-1.5 block text-sm font-medium text-slate-600">正文 <span class="text-rose-500">*</span></label>

                <div id="content-editor" data-placeholder="开始写作…"
                     class="rich-editor overflow-hidden rounded-xl border border-slate-200 bg-white"></div>

                <input id="content" type="hidden" name="content"
                       data-rich-editor="#content-editor"
                       value="{{ old('content', $post->content) }}">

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
                    <select id="status" name="status" data-post-status
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <option value="draft" @selected(old('status', $post->status) === 'draft')>草稿</option>
                        <option value="published" @selected(old('status', $post->status) === 'published')>已发布</option>
                        <option value="scheduled" @selected(old('status', $post->status) === 'scheduled')>定时发布</option>
                    </select>
                </div>

                <div>
                    <label for="published_at" class="mb-1.5 block text-sm font-medium text-slate-600">发布时间</label>
                    <input id="published_at" type="datetime-local" name="published_at"
                           value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i')) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400" data-post-published-hint>
                        已发布且留空：使用当前时间。已发布但填写未来时间：自动记为定时发布。
                    </p>
                    <p class="mt-1 hidden text-xs text-amber-700" data-post-scheduled-hint>
                        定时发布必须填写<strong>晚于现在</strong>的时间；到点后由系统任务自动展示（需服务器 cron 执行 schedule:run）。
                    </p>
                </div>

                <div>
                    <label for="category_id" class="mb-1.5 block text-sm font-medium text-slate-600">分类</label>
                    <select id="category_id" name="category_id"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <option value="">未分类</option>
                        @foreach ($categories as $node)
                            <option value="{{ $node['category']->id }}" @selected((int) old('category_id', $post->category_id) === $node['category']->id)>
                                {{ str_repeat('　', $node['depth']) }}{{ $node['depth'] > 0 ? '└ ' : '' }}{{ $node['category']->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tags" class="mb-1.5 block text-sm font-medium text-slate-600">标签</label>
                    <input id="tags" type="text" name="tags" list="tag-options"
                           value="{{ old('tags', $isEdit ? $post->tags->pluck('name')->implode(', ') : '') }}"
                           placeholder="多个标签用逗号分隔"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <datalist id="tag-options">
                        @foreach ($tagNames as $tagName)
                            <option value="{{ $tagName }}"></option>
                        @endforeach
                    </datalist>
                    <p class="mt-1 text-xs text-slate-400">输入不存在的名称会自动创建标签。</p>
                </div>

                <div>
                    <label for="cover_image" class="mb-1.5 block text-sm font-medium text-slate-600">封面图</label>

                    <div class="grid h-32 place-items-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-slate-50">
                        <img data-cover-preview src="{{ $post->coverUrl() }}" alt="封面预览"
                             class="h-full w-full object-cover {{ $post->coverUrl() ? '' : 'hidden' }}">
                        <p data-cover-placeholder class="text-xs text-slate-400 {{ $post->coverUrl() ? 'hidden' : '' }}">未选择图片</p>
                    </div>

                    <input id="cover_image" type="file" name="cover_image" accept="image/*" data-cover-input
                           class="mt-2 w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-600 file:px-3 file:py-1.5 file:text-xs file:text-white">

                    <p data-cover-filename class="mt-1 hidden text-xs text-slate-400"></p>

                    @if ($post->coverUrl())
                        <label class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                            <input type="checkbox" name="remove_cover" value="1" data-cover-remove
                                   class="h-3.5 w-3.5 rounded border-slate-300 text-rose-500 focus:ring-rose-400">
                            移除当前封面图
                        </label>
                    @endif

                    <p class="mt-1 text-xs text-slate-400">支持 JPG / PNG / GIF / WebP，建议 2MB 以内。</p>
                </div>
            </div>

            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '创建文章' }}
                </button>
                <a href="{{ route('admin.posts.index') }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回列表
                </a>

                @if ($isEdit)
                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>创建时间：{{ $post->created_at?->format('Y-m-d H:i') }}</p>
                        <p>阅读量：{{ $post->views }}</p>
                    </div>
                @endif
            </div>
        </aside>
        <script>
            (() => {
                const status = document.querySelector('[data-post-status]');
                const publishedHint = document.querySelector('[data-post-published-hint]');
                const scheduledHint = document.querySelector('[data-post-scheduled-hint]');

                if (! status) {
                    return;
                }

                const sync = () => {
                    const scheduled = status.value === 'scheduled';
                    scheduledHint?.classList.toggle('hidden', ! scheduled);
                    publishedHint?.classList.toggle('hidden', scheduled);
                };

                status.addEventListener('change', sync);
                sync();
            })();
        </script>
    </form>
@endsection
