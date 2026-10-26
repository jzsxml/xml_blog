@extends('layouts.admin')

@section('title', '问题反馈')
@section('heading', '问题反馈')
@section('subheading', '待处理 ' . $summary['pending'] . ' 条 · 今日 ' . $summary['today'] . ' 条 · 累计 ' . $summary['total'] . ' 条')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">前台每个在线工具页右下角都有「反馈问题」入口，提交时会记录来源工具、问题类型、页面地址与访问者 IP。</p>
        <p class="mt-1.5">
            提交需要过验证码，并受冷却 {{ config('tool_feedback.limits.cooldown') }} 秒、每分钟 {{ config('tool_feedback.limits.per_minute') }} 次、每天 {{ config('tool_feedback.limits.per_day') }} 次的限制；
            同一 IP 最多保留 {{ config('tool_feedback.keep_per_ip') }} 条，更早的会自动清理。
        </p>
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $cards = [
                ['label' => '待处理', 'value' => $summary['pending'], 'hint' => '需要跟进', 'color' => 'from-rose-500 to-orange-500'],
                ['label' => '今日新增', 'value' => $summary['today'], 'hint' => '今天提交', 'color' => 'from-emerald-500 to-teal-500'],
                ['label' => '已处理', 'value' => $summary['handled'], 'hint' => '已跟进完成', 'color' => 'from-sky-500 to-blue-500'],
                ['label' => '累计', 'value' => $summary['total'], 'hint' => '全部反馈', 'color' => 'from-indigo-500 to-violet-500'],
            ];
        @endphp

        @foreach ($cards as $card)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium text-slate-500 sm:text-sm">{{ $card['label'] }}</span>
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-gradient-to-br {{ $card['color'] }}"></span>
                </div>
                <p class="mt-2.5 text-2xl font-bold text-slate-900">{{ $card['value'] }}</p>
                <p class="mt-1 text-xs text-slate-400">{{ $card['hint'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.tool-feedbacks.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <select name="status"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <option value="pending" @selected($status === 'pending')>待处理</option>
                <option value="handled" @selected($status === 'handled')>已处理</option>
                <option value="all" @selected($status === 'all')>全部状态</option>
            </select>

            <select name="tool"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <option value="">全部工具</option>
                @foreach ($tools as $value => $label)
                    <option value="{{ $value }}" @selected($tool === $value)>
                        {{ $label }}（{{ $toolCounts[$value] ?? 0 }}）
                    </option>
                @endforeach
            </select>

            <input type="search" name="q" value="{{ $search }}" placeholder="搜索内容、联系方式、IP 或工具名…"
                   class="w-64 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">

            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                筛选
            </button>

            @if ($search || $tool || $status !== 'pending')
                <a href="{{ route('admin.tool-feedbacks.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
            @endif
        </form>

        <p class="text-xs text-slate-400">当前筛选：{{ $feedbacks->total() }} 条</p>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[70rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">时间</th>
                        <th class="px-5 py-3 font-semibold">工具</th>
                        <th class="px-5 py-3 font-semibold">类型 / 内容</th>
                        <th class="px-5 py-3 font-semibold">联系方式</th>
                        <th class="px-5 py-3 font-semibold">页面 / IP</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($feedbacks as $feedback)
                        <tr class="align-top transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                {{ $feedback->created_at?->format('Y-m-d H:i') }}
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.tool-feedbacks.index', ['tool' => $feedback->tool, 'status' => 'all']) }}"
                                   class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-200">
                                    {{ $feedback->tool_label }}
                                </a>
                                <p class="mt-1.5 font-mono text-[11px] text-slate-400">{{ $feedback->tool }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-700">
                                    {{ $feedback->categoryLabel() }}
                                </span>
                                <p class="mt-2 max-w-md whitespace-pre-line break-words text-xs leading-relaxed text-slate-600">{{ $feedback->content }}</p>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">
                                {{ $feedback->contact ?: '—' }}
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-500">
                                <p class="max-w-[16rem] break-all font-mono text-[11px] text-slate-500">{{ $feedback->page_url ?: '—' }}</p>
                                <p class="mt-1 font-mono text-[11px] text-slate-400">{{ $feedback->ip }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $feedback->isHandled() ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                                    {{ $feedback->statusLabel() }}
                                </span>
                                @if ($feedback->handled_at)
                                    <p class="mt-1.5 text-[11px] text-slate-400">{{ $feedback->handled_at->format('m-d H:i') }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <form action="{{ route('admin.tool-feedbacks.update', $feedback) }}" method="POST" class="inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $feedback->isHandled() ? 'pending' : 'handled' }}">
                                    <button type="submit"
                                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-50">
                                        {{ $feedback->isHandled() ? '恢复待处理' : '标记已处理' }}
                                    </button>
                                </form>

                                <form action="{{ route('admin.tool-feedbacks.destroy', $feedback) }}" method="POST" class="ml-1 inline"
                                      onsubmit="return confirm('删除这条反馈？该操作不可恢复。');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">
                                        删除
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-sm text-slate-400">
                                {{ $status === 'pending' ? '没有待处理的问题反馈，一切正常。' : '没有符合条件的反馈。' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($feedbacks->hasPages())
        <div class="mt-5">
            {{ $feedbacks->links() }}
        </div>
    @endif
@endsection
