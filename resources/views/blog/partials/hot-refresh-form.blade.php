{{--
    单平台热榜手动刷新。POST 到 hot.refresh；from=index 时刷新后回到聚合页。
    $compact 为 true 时用于聚合页卡片上的紧凑按钮。
--}}
@php
    $compact = $compact ?? false;
    $fromIndex = $fromIndex ?? false;
@endphp

<form action="{{ route('hot.refresh', $platform) }}" method="POST" class="inline"
      data-hot-refresh-form
      data-no-loading
      data-hot-refresh-label="{{ $compact ? '刷新' : '刷新榜单' }}">
    @csrf
    @if ($fromIndex)
        <input type="hidden" name="from" value="index">
        @if (! empty($platformFilter))
            <input type="hidden" name="platform_filter" value="{{ $platformFilter }}">
        @endif
    @endif

    <button type="submit"
            class="{{ $compact
                ? 'inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600'
                : 'inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 shadow-sm transition hover:border-indigo-300 hover:text-indigo-700' }}"
            title="仅更新「{{ $platform->name }}」，全站定时采集不受影响（同一 IP 约 {{ $manualRefreshCooldown ?? 120 }} 秒内可点一次）">
        <svg class="{{ $compact ? 'h-3 w-3' : 'h-3.5 w-3.5' }} shrink-0 opacity-80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path d="M3 12a9 9 0 0 1 15.37-6.36L21 3"/><path d="M21 3v6h-6"/><path d="M21 12a9 9 0 0 1-15.37 6.36L3 21"/><path d="M3 21v-6h6"/>
        </svg>
        <span>{{ $compact ? '刷新' : '刷新榜单' }}</span>
    </button>
</form>