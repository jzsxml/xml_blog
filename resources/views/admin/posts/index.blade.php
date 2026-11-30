@extends('layouts.admin')

@section('title', '文章管理')
@section('heading', '文章管理')
@section('subheading', '共 ' . $posts->total() . ' 篇文章')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <form action="{{ route('admin.posts.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="搜索标题或内容…"
                   class="w-56 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">

            <select name="status"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <option value="">全部状态</option>
                <option value="published" @selected($status === 'published')>已发布</option>
                <option value="scheduled" @selected($status === 'scheduled')>定时发布</option>
                <option value="draft" @selected($status === 'draft')>草稿</option>
            </select>

            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                筛选
            </button>

            @if ($search || $status)
                <a href="{{ route('admin.posts.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
            @endif
        </form>

        <a href="{{ route('admin.posts.create') }}"
           class="inline-flex shrink-0 items-center justify-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
            + 新建文章
        </a>
    </div>

    @include('admin.partials.bulk-toolbar', [
        'bulkFormId' => 'posts-bulk',
        'bulkDeleteUrl' => route('admin.posts.bulk-destroy'),
        'bulkStatusUrl' => route('admin.posts.bulk-status'),
        'bulkStatusField' => 'status',
        'bulkStatusButtons' => [
            ['value' => 'published', 'label' => '批量发布'],
            ['value' => 'draft', 'label' => '转为草稿'],
        ],
        'bulkUnit' => '篇',
        'bulkItemName' => '文章',
        'bulkConfirm' => '删除后不可恢复，封面图文件会一并清理。',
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
                        <th class="px-5 py-3 font-semibold">标题</th>
                        <th class="px-5 py-3 font-semibold">分类</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 font-semibold">发布时间</th>
                        <th class="px-5 py-3 font-semibold">阅读</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($posts as $post)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <input type="checkbox" form="posts-bulk" name="ids[]" value="{{ $post->id }}"
                                       data-bulk-item aria-label="选择《{{ $post->title }}》"
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.posts.edit', $post) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                    {{ $post->title }}
                                </a>
                                <p class="mt-1 text-xs text-slate-400">/{{ $post->slug }}</p>
                                @if ($post->tags->isNotEmpty())
                                    <p class="mt-1.5 flex flex-wrap gap-1">
                                        @foreach ($post->tags as $tag)
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] text-indigo-600">{{ $tag->name }}</span>
                                        @endforeach
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $post->category?->name ?? '未分类' }}</td>
                            <td class="px-5 py-4">
                                @if ($post->isScheduledPending())
                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">定时发布</span>
                                @elseif ($post->status === 'published')
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-600">已发布</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">草稿</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $post->published_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $post->views }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    @if ($post->isVisibleOnSite())
                                        <a href="{{ route('posts.show', $post) }}" target="_blank" class="text-slate-400 transition hover:text-indigo-600">预览</a>
                                    @endif
                                    <a href="{{ route('admin.posts.edit', $post) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.posts.destroy', $post) }}" method="POST"
                                          onsubmit="return confirm('确定要删除《{{ $post->title }}》吗？');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-slate-400">
                                没有符合条件的文章。
                                <a href="{{ route('admin.posts.create') }}" class="ml-1 font-medium text-indigo-600 hover:underline">立即创建</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $posts->links() }}
    </div>
@endsection
