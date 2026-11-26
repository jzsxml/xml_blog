@extends('layouts.admin')

@section('title', '工具记录')
@section('heading', '工具记录')
@section('subheading', '共 ' . $summary['total'] . ' 条 · 今日 ' . $summary['today'] . ' 条 · 失败 ' . $summary['failed'] . ' 条')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">在线工具接口的每次调用都会写入这里：成功时包含请求参数与完整返回结果；失败（参数校验不通过、被限流、上游报错、服务端异常）会记下状态与具体原因，一分钟内相同的失败只留一条。</p>
        <p class="mt-1.5">
            前台各工具页的「最近解析 / 最近查询」只展示访问者自己 IP 的记录，可点击回放当时的返回结果；
            每个 IP 在同一工具下最多保留 {{ \App\Models\ToolRecord::KEEP_PER_IP }} 条，超出后自动删除最旧的。
        </p>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @include('admin.partials.trend-bars', [
            'title' => '近 14 日工具调用',
            'series' => $toolTrend,
            'barClass' => 'from-sky-500 to-blue-400',
        ])
        @php
            $usageRows = $toolUsage->map(fn ($row) => [
                'label' => $tools[$row->tool] ?? $row->tool,
                'value' => (int) $row->total,
                'extra' => (int) $row->failed > 0 ? '失败 '.(int) $row->failed : null,
            ]);
        @endphp
        @include('admin.partials.ranked-bars', [
            'title' => '工具用量排行',
            'rows' => $usageRows,
            'suffix' => ' 次',
        ])
    </div>

    <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $cards = [
                ['label' => '总记录', 'value' => $summary['total'], 'hint' => '各工具合计', 'color' => 'from-indigo-500 to-violet-500'],
                ['label' => '今日记录', 'value' => $summary['today'], 'hint' => '今天产生的调用', 'color' => 'from-emerald-500 to-teal-500'],
                ['label' => '失败记录', 'value' => $summary['failed'], 'hint' => '平台侧解析失败', 'color' => 'from-rose-500 to-orange-500'],
                ['label' => '独立 IP', 'value' => $summary['ips'], 'hint' => '按 IP 去重', 'color' => 'from-sky-500 to-blue-500'],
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
        <form action="{{ route('admin.tool-records.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <select name="tool"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <option value="">全部工具</option>
                @foreach ($tools as $value => $label)
                    <option value="{{ $value }}" @selected($tool === $value)>
                        {{ $label }}（{{ $toolCounts[$value] ?? 0 }}）
                    </option>
                @endforeach
            </select>

            <select name="status"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                <option value="">全部状态</option>
                <option value="success" @selected($status === 'success')>成功</option>
                <option value="failed" @selected($status === 'failed')>失败</option>
            </select>

            <input type="search" name="q" value="{{ $search }}" placeholder="搜索输入内容、标题或 IP…"
                   class="w-56 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">

            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                筛选
            </button>

            @if ($search || $tool || $status)
                <a href="{{ route('admin.tool-records.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
            @endif

            <a href="{{ route('admin.tool-records.export', request()->query()) }}"
               class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100">
                导出 CSV
            </a>
        </form>

        @if ($summary['total'] > 0)
            <form action="{{ route('admin.tool-records.clear') }}" method="POST"
                  onsubmit="return confirm('清空全部工具记录？该操作不可恢复，前台各工具的「最近解析」也会清空。');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                    清空全部记录
                </button>
            </form>
        @endif
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[64rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">时间</th>
                        <th class="px-5 py-3 font-semibold">工具</th>
                        <th class="px-5 py-3 font-semibold">输入</th>
                        <th class="px-5 py-3 font-semibold">结果摘要</th>
                        <th class="px-5 py-3 font-semibold">IP</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($records as $record)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-500">
                                {{ $record->created_at?->format('Y-m-d H:i') }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ $record->toolLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <p class="max-w-xs break-all font-mono text-xs text-slate-600">{{ $record->input }}</p>
                                @if (filled($record->title) && $record->title !== $record->input)
                                    <p class="mt-1 max-w-xs truncate text-xs text-slate-400">{{ $record->title }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">
                                <p class="max-w-sm text-xs leading-relaxed">{{ $record->summary() ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-500">{{ $record->ip }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $record->isSuccess() ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' }}">
                                    {{ $record->isSuccess() ? '成功' : '失败' }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="#record-{{ $record->id }}" class="text-slate-400 transition hover:text-indigo-600">结果</a>
                                    <form action="{{ route('admin.tool-records.destroy', $record) }}" method="POST"
                                          onsubmit="return confirm('删除这条记录？');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <tr id="record-{{ $record->id }}" class="bg-slate-50/60">
                            <td colspan="7" class="px-5 py-0">
                                <details class="group py-2">
                                    <summary class="cursor-pointer text-xs font-medium text-slate-500 transition hover:text-indigo-600">
                                        查看完整返回结果{{ $record->isSuccess() ? '' : '（失败信息）' }}
                                    </summary>

                                    @if (filled($record->prettyResult()))
                                        <pre class="mt-2 max-h-80 overflow-auto rounded-xl bg-slate-900 p-4 text-[11px] leading-relaxed text-slate-100">{{ $record->prettyResult() }}</pre>
                                    @else
                                        <p class="mt-2 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-600">
                                            {{ $record->message ?: '没有可展示的返回结果。' }}
                                        </p>
                                    @endif
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-slate-400">
                                还没有工具记录，前台使用 IP 查询 / B 站解析 / 短视频去水印 / VIP 视频解析 / 图片处理 / PDF 工具 / 视频处理 / 网页抓取后会自动写入。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $records->links() }}
    </div>
@endsection
