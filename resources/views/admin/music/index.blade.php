@extends('layouts.admin')

@section('title', '音乐盒')
@section('heading', '音乐盒')
@section('subheading', '共 ' . $tracks->total() . ' 首 · 已发布 ' . $publishedCount . ' 首 · 前台右下角播放器常驻，切页不中断')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">音频保存在 <code class="rounded bg-white px-1.5 py-0.5 text-xs">storage/app/private/music</code>，由路由输出，无需 <code class="rounded bg-white px-1.5 py-0.5 text-xs">storage:link</code>。</p>
        <p class="mt-1.5">
            输出接口支持
            <code class="rounded bg-white px-1.5 py-0.5 text-xs">Range</code>
            请求，进度条可任意拖动；单文件上传上限 {{ $audioMaxKb / 1024 }}MB（PHP 默认限制），更大的文件请填「音频外链」。
        </p>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.music.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="搜索曲目或歌手…"
                   class="w-56 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">

            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                搜索
            </button>

            @if ($search)
                <a href="{{ route('admin.music.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('music.index') }}" target="_blank"
               class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                前台音乐盒 ↗
            </a>
            <a href="{{ route('admin.music.create') }}"
               class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                + 添加曲目
            </a>
        </div>
    </div>

    @include('admin.partials.bulk-toolbar', [
        'bulkFormId' => 'music-bulk',
        'bulkDeleteUrl' => route('admin.music.bulk-destroy'),
        'bulkStatusUrl' => route('admin.music.bulk-status'),
        'bulkStatusField' => 'published',
        'bulkStatusButtons' => [
            ['value' => '1', 'label' => '批量发布'],
            ['value' => '0', 'label' => '批量取消发布'],
        ],
        'bulkUnit' => '首',
        'bulkItemName' => '曲目',
        'bulkConfirm' => '删除后不可恢复，音频与封面文件会一并删除。',
    ])

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="w-10 px-5 py-3">
                            <input type="checkbox" data-bulk-all aria-label="全选本页"
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                        </th>
                        <th class="px-5 py-3 font-semibold">排序</th>
                        <th class="px-5 py-3 font-semibold">曲目</th>
                        <th class="px-5 py-3 font-semibold">时长</th>
                        <th class="px-5 py-3 font-semibold">大小</th>
                        <th class="px-5 py-3 font-semibold">播放</th>
                        <th class="px-5 py-3 font-semibold">来源</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tracks as $track)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <input type="checkbox" form="music-bulk" name="ids[]" value="{{ $track->id }}"
                                       data-bulk-item aria-label="选择《{{ $track->title }}》"
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $track->sort_order }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($track->coverUrl() !== '')
                                        <img src="{{ $track->coverUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                                    @else
                                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-slate-100 text-xs text-slate-400">♪</span>
                                    @endif

                                    <div class="min-w-0">
                                        <a href="{{ route('admin.music.edit', $track) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                            {{ $track->title }}
                                        </a>
                                        <p class="mt-0.5 truncate text-xs text-slate-400">
                                            {{ $track->artist !== '' ? $track->artist : '未填写歌手' }}
                                        </p>
                                        @if ($track->tagsArray() !== [])
                                            <div class="mt-1 flex flex-wrap gap-1">
                                                @foreach ($track->tagsArray() as $tagName)
                                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500">#{{ $tagName }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $track->durationText() ?: '—' }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $track->humanSize() }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $track->playCountText() }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ $track->hasExternalAudio() ? '外链' : '本站' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($track->isPublished())
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700">已发布</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">草稿</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <audio controls preload="none" src="{{ $track->audioUrl() }}"
                                           class="h-8 w-40 align-middle"></audio>

                                    <a href="{{ route('admin.music.edit', $track) }}" class="text-indigo-600 hover:underline">编辑</a>

                                    <form action="{{ route('admin.music.destroy', $track) }}" method="POST"
                                          onsubmit="return confirm('删除曲目《{{ $track->title }}》？音频文件会一并删除。');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-16 text-center text-slate-400">
                                还没有曲目，
                                <a href="{{ route('admin.music.create') }}" class="font-medium text-indigo-600 hover:underline">立即添加</a>
                                。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $tracks->links() }}
    </div>

@endsection
