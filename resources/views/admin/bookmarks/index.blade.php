@extends('layouts.admin')

@section('title', '收藏夹')
@section('heading', '收藏夹')
@section('subheading', '共 ' . $bookmarks->total() . ' 条收藏 · 累计访问 ' . $totalClicks . ' 次')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">把常看的网站、文档与工具收到这里，前台「收藏夹」页面会按标签整理展示。</p>
        <p class="mt-1.5">
            网址需以 <code class="rounded bg-white px-1.5 py-0.5 text-xs">http://</code> 或
            <code class="rounded bg-white px-1.5 py-0.5 text-xs">https://</code> 开头；
            标签与文章、资源共用同一套，前台可点击标签筛选。
        </p>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.bookmarks.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="搜索名称或网址…"
                   class="w-56 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                搜索
            </button>
            @if ($search)
                <a href="{{ route('admin.bookmarks.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
            @endif
        </form>

        <a href="{{ route('admin.bookmarks.create') }}"
           class="inline-flex shrink-0 items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
            + 添加收藏
        </a>
    </div>

    @include('admin.partials.bulk-toolbar', [
        'bulkFormId' => 'bookmark-bulk',
        'bulkDeleteUrl' => route('admin.bookmarks.bulk-destroy'),
        'bulkStatusUrl' => route('admin.bookmarks.bulk-status'),
        'bulkStatusButtons' => [
            ['value' => 'published', 'label' => '批量发布'],
            ['value' => 'draft', 'label' => '批量隐藏'],
        ],
        'bulkUnit' => '条',
        'bulkItemName' => '收藏',
        'bulkConfirm' => '删除后不可恢复。',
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
                        <th class="px-5 py-3 font-semibold">收藏</th>
                        <th class="px-5 py-3 font-semibold">标签</th>
                        <th class="px-5 py-3 font-semibold">访问</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 font-semibold">排序</th>
                        <th class="px-5 py-3 font-semibold">更新时间</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookmarks as $bookmark)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <input type="checkbox" form="bookmark-bulk" name="ids[]" value="{{ $bookmark->id }}"
                                       data-bulk-item aria-label="选择《{{ $bookmark->title }}》"
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-start gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $bookmark->iconColor() }} text-xs font-bold text-white">
                                        {{ $bookmark->iconLabel() }}
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.bookmarks.edit', $bookmark) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                            {{ $bookmark->title }}
                                        </a>
                                        <a href="{{ $bookmark->url }}" target="_blank" rel="noopener nofollow"
                                           class="mt-1 block max-w-xs truncate font-mono text-xs text-slate-400 hover:text-indigo-500">
                                            {{ $bookmark->url }}
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                @forelse ($bookmark->tags as $tag)
                                    <span class="mr-1 inline-block rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] text-indigo-600">{{ $tag->name }}</span>
                                @empty
                                    <span class="text-xs text-slate-400">—</span>
                                @endforelse
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $bookmark->clicks }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $bookmark->isPublished() ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ \App\Models\Bookmark::STATUSES[$bookmark->status] ?? $bookmark->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $bookmark->sort_order }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $bookmark->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ $bookmark->url }}" target="_blank" rel="noopener nofollow"
                                       class="text-slate-400 transition hover:text-indigo-600">打开</a>
                                    <a href="{{ route('admin.bookmarks.edit', $bookmark) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    {{-- 带上当前搜索 / 翻页参数，删除后能停在原来的位置 --}}
                                    <form action="{{ route('admin.bookmarks.destroy', ['bookmark' => $bookmark] + request()->query()) }}" method="POST"
                                          onsubmit="return confirm('删除收藏《{{ $bookmark->title }}》？');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-16 text-center text-slate-400">
                                还没有收藏，
                                <a href="{{ route('admin.bookmarks.create') }}" class="font-medium text-indigo-600 hover:underline">立即添加</a>
                                。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $bookmarks->links() }}
    </div>

@endsection
