@extends('layouts.admin')

@section('title', '热榜管理')
@section('heading', '热榜管理')
@section('subheading', '共 ' . $platforms->total() . ' 个平台 · 定时 hot:fetch / 前台手动刷新')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">维护热榜平台与条目；采集由 <code class="rounded bg-white px-1.5 py-0.5 text-xs">php artisan hot:fetch</code>（或队列 Job）写入，前台 <code class="rounded bg-white px-1.5 py-0.5 text-xs">/hot</code> 按平台展示。</p>
        <p class="mt-1.5">也可在本后台手工改条目；采集按 <code class="rounded bg-white px-1.5 py-0.5 text-xs">platform_id + external_id</code> 幂等更新。定时任务日志：<code class="rounded bg-white px-1.5 py-0.5 text-xs">storage/logs/hot-fetch.log</code>。</p>
    </div>

    @if (is_array($lastHotFetch ?? null))
        <div class="mt-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600 shadow-sm">
            <p class="font-medium text-slate-800">最近一轮采集</p>
            <p class="mt-1 text-xs text-slate-500">
                {{ isset($lastHotFetch['finished_at']) ? \Illuminate\Support\Carbon::parse($lastHotFetch['finished_at'])->format('Y-m-d H:i:s') : '—' }}
                · 成功 {{ (int) ($lastHotFetch['ok'] ?? 0) }} / 共 {{ (int) ($lastHotFetch['total'] ?? 0) }} 平台
                @if ((int) ($lastHotFetch['failed'] ?? 0) > 0)
                    · <span class="text-rose-600">失败或空结果 {{ (int) $lastHotFetch['failed'] }} 个</span>
                @endif
            </p>
            @php
                $problems = collect($lastHotFetch['platforms'] ?? [])->filter(
                    fn (array $row): bool => in_array($row['status'] ?? '', ['failed', 'empty'], true),
                );
            @endphp
            @if ($problems->isNotEmpty())
                <ul class="mt-2 space-y-1 text-xs text-rose-700">
                    @foreach ($problems->take(6) as $slug => $row)
                        <li><span class="font-mono">{{ $slug }}</span> — {{ $row['message'] ?? $row['status'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.hot-items.index') }}"
           class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
            查看全部条目
        </a>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('hot.index') }}" target="_blank"
               class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                前台热榜 ↗
            </a>
            <a href="{{ route('admin.hot-platforms.create') }}"
               class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
                + 添加平台
            </a>
        </div>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">平台</th>
                        <th class="px-5 py-3 font-semibold">标识</th>
                        <th class="px-5 py-3 font-semibold">条目</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 font-semibold">排序</th>
                        <th class="px-5 py-3 font-semibold">最近同步</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($platforms as $platform)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <div class="flex items-start gap-3">
                                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-gradient-to-br {{ $platform->colorClass() }} text-xs font-bold text-white">
                                        {{ $platform->iconLabel() }}
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.hot-platforms.edit', $platform) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                            {{ $platform->name }}
                                        </a>
                                        @if (filled($platform->source_url))
                                            <a href="{{ $platform->source_url }}" target="_blank" rel="noopener nofollow"
                                               class="mt-1 block max-w-xs truncate font-mono text-xs text-slate-400 hover:text-indigo-500">
                                                {{ $platform->source_url }}
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-500">/hot/{{ $platform->slug }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $platform->items_count }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $platform->is_enabled ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $platform->is_enabled ? '已启用' : '已停用' }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $platform->sort_order }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $platform->synced_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.hot-items.index', ['platform' => $platform->id]) }}"
                                       class="text-slate-400 transition hover:text-indigo-600">条目</a>
                                    <a href="{{ route('admin.hot-platforms.edit', $platform) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.hot-platforms.destroy', $platform) }}" method="POST"
                                          onsubmit="return confirm('删除平台《{{ $platform->name }}》？其下 {{ $platform->items_count }} 条榜单条目会一并删除。');">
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
                                还没有热榜平台，
                                <a href="{{ route('admin.hot-platforms.create') }}" class="font-medium text-indigo-600 hover:underline">立即添加</a>
                                。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $platforms->links() }}
    </div>
@endsection
