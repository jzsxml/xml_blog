@extends('layouts.admin')

@section('title', '热榜条目')
@section('heading', '热榜条目')
@section('subheading', '共 ' . $items->total() . ' 条 · 按平台筛选或搜索标题')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">条目即榜单上的一条内容，按「平台 + 排名」展示。主要由 hot:fetch 采集写入，也可在此手工增删改。</p>
        <p class="mt-1.5">
            「平台条目 ID」与「抓取时间」用于采集幂等：按
            <code class="rounded bg-white px-1.5 py-0.5 text-xs">platform_id + external_id</code>
            去重更新，同一条内容不会重复插入。
        </p>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.hot-items.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <select name="platform"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <option value="">全部平台</option>
                @foreach ($platforms as $platform)
                    <option value="{{ $platform->id }}" @selected($platformId === $platform->id)>{{ $platform->name }}</option>
                @endforeach
            </select>

            <input type="search" name="q" value="{{ $search }}" placeholder="搜索标题或摘要…"
                   class="w-56 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">

            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                筛选
            </button>

            @if ($search || $platformId)
                <a href="{{ route('admin.hot-items.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
            @endif
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.hot-platforms.index') }}"
               class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                平台管理
            </a>
            <a href="{{ route('admin.hot-items.create', array_filter(['platform' => $platformId])) }}"
               class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                + 添加条目
            </a>
        </div>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">排名</th>
                        <th class="px-5 py-3 font-semibold">标题</th>
                        <th class="px-5 py-3 font-semibold">平台</th>
                        <th class="px-5 py-3 font-semibold">热度</th>
                        <th class="px-5 py-3 font-semibold">标签</th>
                        <th class="px-5 py-3 font-semibold">抓取时间</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $item)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <span class="grid h-7 w-7 place-items-center rounded-lg text-xs font-semibold {{ $item->rankClass() }}">
                                    {{ $item->rank }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.hot-items.edit', $item) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                    {{ $item->title }}
                                </a>
                                @if (filled($item->description))
                                    <p class="mt-1 max-w-md truncate text-xs text-slate-400">{{ $item->description }}</p>
                                @elseif (filled($item->url))
                                    <p class="mt-1 max-w-md truncate font-mono text-xs text-slate-400">{{ $item->url }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ $item->platform?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $item->hotValueText() }}</td>
                            <td class="px-5 py-4">
                                @if (filled($item->label))
                                    <span class="rounded px-1.5 py-0.5 text-[11px] {{ $item->labelClass() }}">{{ $item->label }}</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $item->fetched_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.hot-items.edit', $item) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.hot-items.destroy', $item) }}" method="POST"
                                          onsubmit="return confirm('删除条目《{{ $item->title }}》？');">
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
                                还没有榜单条目，
                                <a href="{{ route('admin.hot-items.create') }}" class="font-medium text-indigo-600 hover:underline">立即添加</a>
                                。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $items->links() }}
    </div>
@endsection
