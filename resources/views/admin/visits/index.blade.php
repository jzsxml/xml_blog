@extends('layouts.admin')

@section('title', '访客记录')
@section('heading', '访客记录')
@section('subheading', '共 ' . $summary['total'] . ' 条访问 · 独立 IP ' . $summary['uniqueIps'] . ' 个')

@section('content')
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $cards = [
                ['label' => '总访问量', 'value' => $summary['total'], 'hint' => "其中爬虫 {$summary['bots']} 次 · 后台操作 {$summary['admin']} 次", 'color' => 'from-indigo-500 to-violet-500'],
                ['label' => '今日访问', 'value' => $summary['today'], 'hint' => "今日独立 IP {$summary['todayUniqueIps']} 个", 'color' => 'from-emerald-500 to-teal-500'],
                ['label' => '独立 IP', 'value' => $summary['uniqueIps'], 'hint' => '同一 IP 只计一次', 'color' => 'from-amber-500 to-orange-500'],
                ['label' => '覆盖国家 / 地区', 'value' => $summary['countries'], 'hint' => '由离线 ip2region 库解析', 'color' => 'from-sky-500 to-blue-500'],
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

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @include('admin.partials.trend-bars', [
            'title' => '近 14 日访问趋势（前台真人）',
            'series' => $visitTrend,
            'barClass' => 'from-indigo-500 to-violet-400',
        ])
        @php
            $pathRows = $topPaths->map(fn ($row) => ['label' => $row->path, 'value' => (int) $row->hits]);
        @endphp
        @include('admin.partials.ranked-bars', [
            'title' => '热门入口页 · 近 7 日',
            'rows' => $pathRows,
            'suffix' => ' 次',
        ])
    </div>

    @if ($topCountries->isNotEmpty())
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold text-slate-800">访问来源地区</h2>
                <span class="text-xs text-slate-400">按访问次数排序</span>
            </div>

            @php $max = max(1, (int) $topCountries->max('visits')); @endphp

            <div class="mt-4 space-y-2.5">
                @foreach ($topCountries as $row)
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-28 shrink-0 truncate text-slate-600">{{ $row->country }}</span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500"
                                 style="width: {{ max(4, (int) round($row->visits / $max * 100)) }}%"></div>
                        </div>
                        <span class="w-28 shrink-0 text-right text-xs text-slate-400">{{ $row->visits }} 次 · {{ $row->ips }} IP</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <form action="{{ route('admin.visits.index') }}" method="GET" class="mt-5 flex flex-wrap items-center gap-2">
        <input type="search" name="q" value="{{ $search }}" placeholder="搜索 IP、页面、归属地…"
               class="w-60 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">

        <select name="country"
                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            <option value="">全部国家 / 地区</option>
            @foreach ($countries as $item)
                <option value="{{ $item }}" @selected($country === $item)>{{ $item }}</option>
            @endforeach
        </select>

        <select name="area"
                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            @foreach ($areas as $value => $label)
                <option value="{{ $value }}" @selected($area === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <select name="range"
                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            @foreach ($ranges as $value => $label)
                <option value="{{ $value }}" @selected($range === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-600">
            <input type="checkbox" name="humans" value="1" @checked($humansOnly)
                   class="h-4 w-4 rounded border-slate-300 text-indigo-600">
            只看真人访问
        </label>

        <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
            筛选
        </button>

        @if ($search || $country || $humansOnly || $area !== 'all' || $range !== 'all')
            <a href="{{ route('admin.visits.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
        @endif

        <a href="{{ route('admin.visits.export', request()->query()) }}"
           class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100">
            导出 CSV
        </a>
    </form>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[64rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">时间</th>
                        <th class="px-5 py-3 font-semibold">IP</th>
                        <th class="px-5 py-3 font-semibold">归属地</th>
                        <th class="px-5 py-3 font-semibold">访问页面</th>
                        <th class="px-5 py-3 font-semibold">来源</th>
                        <th class="px-5 py-3 font-semibold">客户端</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($visits as $visit)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-500">
                                {{ $visit->visited_at?->format('m-d H:i') }}
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="font-mono text-slate-700">{{ $visit->ip }}</span>
                                @if ($visit->scope && $visit->scope !== '公网地址')
                                    <span class="ml-1.5 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500">{{ $visit->scope }}</span>
                                @endif
                            </td>

                            <td class="px-5 py-3.5">
                                <p class="text-slate-700">{{ $visit->locationText() }}</p>
                                @if ($visit->isp)
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $visit->isp }}</p>
                                @endif
                            </td>

                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] {{ $visit->area === \App\Models\Visit::AREA_ADMIN ? 'bg-violet-50 text-violet-600' : 'bg-slate-100 text-slate-500' }}">
                                        {{ $visit->areaLabel() }}
                                    </span>
                                    @if (strtoupper((string) $visit->method) !== 'GET')
                                        <span class="shrink-0 rounded-full bg-sky-50 px-2 py-0.5 text-[11px] text-sky-600">
                                            {{ $visit->methodLabel() }}
                                        </span>
                                    @endif
                                    <span class="break-all font-mono text-xs text-slate-600">{{ $visit->path }}</span>
                                </div>
                            </td>

                            <td class="px-5 py-3.5 text-xs text-slate-500">
                                {{ $visit->refererHost() ?? '直接访问' }}
                            </td>

                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-2 py-0.5 text-[11px] {{ $visit->is_bot ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $visit->deviceLabel() }}
                                </span>
                                <p class="mt-1 text-xs text-slate-400">{{ $visit->browserLabel() }} · {{ $visit->osLabel() }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center text-slate-400">
                                还没有访客记录，前台页面被访问后会自动记录。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div>{{ $visits->links() }}</div>

        @if ($summary['total'] > 0)
            <form action="{{ route('admin.visits.clear') }}" method="POST"
                  onsubmit="return confirm('清空全部访客记录？该操作不可恢复。');">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50">
                    清空记录
                </button>
            </form>
        @endif
    </div>
@endsection
