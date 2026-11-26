@php
    /** @var list<array{label: string, total: int}> $series */
    $series = $series ?? [];
    $title = $title ?? '';
    $emptyText = $emptyText ?? '暂无数据';
    $max = max(1, collect($series)->max('total') ?? 0);
    $sum = collect($series)->sum('total');
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <h2 class="text-sm font-semibold text-slate-800">{{ $title }}</h2>
        @if ($sum > 0)
            <span class="text-xs text-slate-400">合计 {{ $sum }} 次</span>
        @endif
    </div>

    @if ($series === [] || $sum === 0)
        <p class="mt-6 text-center text-sm text-slate-400">{{ $emptyText }}</p>
    @else
        <div class="mt-4 flex items-end gap-1 sm:gap-1.5" style="height: 7rem;">
            @foreach ($series as $point)
                @php
                    $height = max(8, (int) round(($point['total'] / $max) * 100));
                @endphp
                <div class="flex h-full min-w-0 flex-1 flex-col items-center justify-end gap-1">
                    <span class="text-[10px] font-medium tabular-nums text-slate-500">{{ $point['total'] > 0 ? $point['total'] : '' }}</span>
                    <div class="flex h-[5.5rem] w-full max-w-[2.5rem] items-end justify-center rounded-t-md bg-slate-100">
                        <div class="w-full rounded-t-md bg-gradient-to-t {{ $barClass ?? 'from-indigo-500 to-violet-400' }}"
                             style="height: {{ $height }}%;"></div>
                    </div>
                    <span class="w-full truncate text-center text-[10px] text-slate-400">{{ $point['label'] }}</span>
                </div>
            @endforeach
        </div>
    @endif
</section>