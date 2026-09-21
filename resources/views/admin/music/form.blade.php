@extends('layouts.admin')

@php
    $isEdit = $track->exists;
@endphp

@section('title', $isEdit ? '编辑曲目' : '添加曲目')
@section('heading', $isEdit ? '编辑曲目' : '添加曲目')
@section('subheading', $isEdit ? $track->title : '上传音频，前台音乐盒会立即出现在播放列表里')

@section('content')
    <form action="{{ $isEdit ? route('admin.music.update', $track) : route('admin.music.store') }}" method="POST"
          enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="title" class="mb-1.5 block text-sm font-medium text-slate-600">曲目名称 <span class="text-rose-500">*</span></label>
                    <input id="title" type="text" name="title" value="{{ old('title', $track->title) }}" required
                           placeholder="例如：晴天"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    @error('title')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="artist" class="mb-1.5 block text-sm font-medium text-slate-600">歌手 / 作者</label>
                    <input id="artist" type="text" name="artist" value="{{ old('artist', $track->artist) }}"
                           placeholder="例如：周杰伦"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    @error('artist')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="tags" class="mb-1.5 block text-sm font-medium text-slate-600">标签</label>
                <input id="tags" type="text" name="tags" value="{{ old('tags', implode(', ', $track->tagsArray())) }}"
                       placeholder="例如：轻音乐, 纯音乐, 夜间"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <p class="mt-1 text-xs text-slate-400">用逗号分隔，前台音乐盒可按标签筛选。</p>
                @error('tags')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            {{-- 音频：上传或外链 --}}
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                <p class="text-sm font-medium text-slate-600">音频 <span class="text-rose-500">*</span></p>
                <p class="mt-1 text-xs text-slate-400">
                    支持 {{ implode(' / ', $extensions) }}；单文件不超过 {{ $audioMaxKb / 1024 }}MB（PHP 默认上传上限，可在 php.ini 调整）。
                </p>

                <div class="mt-3 space-y-3">
                    <div>
                        <label for="audio_file" class="mb-1.5 block text-xs font-medium text-slate-500">上传音频文件</label>
                        <input id="audio_file" type="file" name="audio_file" accept="audio/*,.mp3,.m4a,.aac,.wav,.ogg,.flac"
                               data-music-duration="#duration"
                               class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-white text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-l-xl file:border-0 file:bg-slate-100 file:px-3.5 file:py-2.5 file:text-xs file:font-medium file:text-slate-600 hover:file:bg-slate-200">
                        @error('audio_file')
                            <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="audio_url" class="mb-1.5 block text-xs font-medium text-slate-500">或填写音频外链</label>
                        <input id="audio_url" type="text" name="audio_url" value="{{ old('audio_url', $track->hasExternalAudio() ? $track->audio : '') }}"
                               placeholder="https://cdn.example.com/song.mp3"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-mono text-xs outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        <p class="mt-1 text-xs text-slate-400">大文件建议放到对象存储 / CDN 后填外链，避免受上传体积限制。</p>
                        @error('audio_url')
                            <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($isEdit && $track->audio !== '')
                        <div class="rounded-xl bg-white px-3.5 py-2.5 text-xs text-slate-500">
                            <p>
                                当前音频：{{ $track->hasExternalAudio() ? '外链' : '本站文件' }}
                                <code class="break-all text-[11px]">{{ $track->original_name ?: $track->audio }}</code>
                                @if ($track->humanSize() !== '—')
                                    · {{ $track->humanSize() }}
                                @endif
                            </p>
                            <audio controls preload="metadata" src="{{ $track->audioUrl() }}" class="mt-2 h-8 w-full max-w-sm"></audio>
                        </div>
                    @endif
                </div>
            </div>

            {{-- 封面：上传或外链 --}}
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                <p class="text-sm font-medium text-slate-600">封面</p>

                <div class="mt-3 flex flex-wrap items-start gap-4">
                    <div class="grid h-24 w-24 shrink-0 place-items-center overflow-hidden rounded-xl border border-dashed border-slate-300 bg-white p-1.5">
                        @if ($track->coverUrl() !== '')
                            <img src="{{ $track->coverUrl() }}" alt="" class="max-h-full max-w-full rounded-lg object-contain">
                        @else
                            <span class="text-xs text-slate-400">未设置</span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1 space-y-2.5">
                        <input type="file" name="cover_file" accept="image/png,image/jpeg,image/webp"
                               class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-white text-xs text-slate-500 file:mr-3 file:cursor-pointer file:rounded-l-xl file:border-0 file:bg-slate-100 file:px-3.5 file:py-2.5 file:text-xs file:font-medium file:text-slate-600 hover:file:bg-slate-200">
                        @error('cover_file')
                            <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                        @enderror

                        <input type="text" name="cover_url" value="{{ old('cover_url') }}"
                               placeholder="或填写封面外链地址（https://…）"
                               class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        @error('cover_url')
                            <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                        @enderror

                        @if ($track->cover !== '')
                            <label class="flex items-center gap-1.5 text-xs text-rose-500">
                                <input type="checkbox" name="remove_cover" value="1"
                                       class="h-3.5 w-3.5 rounded border-slate-300 text-rose-500 focus:ring-rose-300">
                                移除当前封面
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">简介</label>
                <textarea id="description" name="description" rows="3"
                          placeholder="可选：前台音乐盒列表会显示这段说明"
                          class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('description', $track->description) }}</textarea>
                @error('description')
                    <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="duration" class="mb-1.5 block text-sm font-medium text-slate-600">时长（秒）</label>
                    <input id="duration" type="number" name="duration" min="0" max="86400"
                           value="{{ old('duration', $track->duration ?: 0) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">选择音频文件后会自动读取并填充，也可手工修改。</p>
                    @error('duration')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-slate-600">排序</label>
                    <input id="sort_order" type="number" name="sort_order" min="0" max="99999"
                           value="{{ old('sort_order', $track->sort_order) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">数字越小越靠前。</p>
                    @error('sort_order')
                        <p class="mt-1.5 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <aside class="space-y-5">
            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <label class="flex items-center gap-2 text-sm font-medium text-slate-600">
                    <input type="checkbox" name="is_published" value="1"
                           @checked((bool) old('is_published', $isEdit ? $track->is_published : true))
                           class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-300">
                    发布到前台
                </label>
                <p class="text-xs text-slate-400">取消勾选后前台不显示，后台列表仍可试听。</p>

                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '保存曲目' }}
                </button>

                <a href="{{ route('admin.music.index') }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回曲目列表
                </a>

                @if ($isEdit)
                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>创建：{{ $track->created_at?->format('Y-m-d H:i') }}</p>
                        <p>更新：{{ $track->updated_at?->format('Y-m-d H:i') }}</p>
                    </div>
                @endif
            </div>
        </aside>
    </form>

    <script>
        // 选择音频后用浏览器读取时长（秒），回填到「时长」输入框
        document.querySelectorAll('input[type="file"][data-music-duration]').forEach(function (input) {
            input.addEventListener('change', function () {
                var file = input.files && input.files[0];
                var target = document.querySelector(input.dataset.musicDuration);

                if (! file || ! target) {
                    return;
                }

                var url = URL.createObjectURL(file);
                var probe = new Audio();

                probe.preload = 'metadata';
                probe.addEventListener('loadedmetadata', function () {
                    if (Number.isFinite(probe.duration) && probe.duration > 0) {
                        target.value = Math.round(probe.duration);
                    }

                    URL.revokeObjectURL(url);
                });
                probe.addEventListener('error', function () {
                    URL.revokeObjectURL(url);
                });
                probe.src = url;
            });
        });
    </script>
@endsection
