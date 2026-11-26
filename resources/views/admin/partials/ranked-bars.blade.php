@php
    /** @var iterable<int, object|array<string, mixed>> $rows */
    $rows = collect($rows ?? []);
    $title = $title ?? '';
    $labelKey = $labelKey ?? 'label';
    $valueKey = $valueKey ?? 'value';
    $suffix = $suffix ?? '';
    $emptyText = $emptyText ?? '暂无数据';
    $max = max(1, (int) $rows->max($valueKey));
@endphp

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h2 class="text-sm font-semibold text-slate-800">{{ $title }}</h2>

    @if ($rows->isEmpty())
        <p class="mt-4 text-sm text-slate-400">{{ $emptyText }}</p>
    @else
        <div class="mt-4 space-y-2.5">
            @foreach ($rows as $row)
                @php
                    $label = is_array($row) ? ($row[$labelKey] ?? '') : ($row->{$labelKey} ?? '');
                    $value = (int) (is_array($row) ? ($row[$valueKey] ?? 0) : ($row->{$valueKey} ?? 0));
                    $extra = is_array($row) ? ($row['extra'] ?? null) : ($row->extra ?? null);
                @endphp
                <div class="flex items-center gap-3 text-sm">
                    <span class="w-36 shrink-0 truncate text-slate-600" title="{{ $label }}">{{ $label }}</span>
                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-gradient-to-r {{ $barClass ?? 'from-indigo-500 to-violet-500' }}"
                             style="width: {{ max(4, (int) round($value / $max * 100)) }}%;"></div>
                    </div>
                    <span class="w-24 shrink-0 text-right text-xs text-slate-400">
                        {{ $value }}{{ $suffix }}
                        @if (filled($extra))
                            <span class="text-rose-500">· {{ $extra }}</span>
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</section>