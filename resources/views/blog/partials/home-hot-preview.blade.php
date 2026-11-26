@php
    $preview = $hotPreview ?? null;
@endphp

@if (is_array($preview) && ($preview['items'] ?? collect())->isNotEmpty())
    @php
        /** @var \App\Models\HotPlatform $previewPlatform */
        $previewPlatform = $preview['platform'];
        $previewItems = $preview['items'];
    @endphp

    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="flex items-center justify-between gap-2 text-sm font-semibold text-slate-900">
            <span class="flex min-w-0 items-center gap-2">
                <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-gradient-to-br {{ $previewPlatform->colorClass() }} text-[10px] font-bold text-white">
                    {{ $previewPlatform->iconLabel() }}
                </span>
                <span class="truncate">{{ $previewPlatform->name }}</span>
            </span>
            <a href="{{ route('hot.index') }}" class="shrink-0 text-xs font-medium text-indigo-600 transition hover:text-indigo-700">热榜 →</a>
        </h2>

        <ol class="mt-4 space-y-3">
            @foreach ($previewItems as $item)
                <li class="flex gap-2.5">
                    <span class="mt-0.5 w-5 shrink-0 text-center text-xs font-bold {{ $item->rank <= 3 ? 'text-rose-500' : 'text-slate-300' }}">
                        {{ $item->rank }}
                    </span>
                    <div class="min-w-0">
                        @if (filled($item->url))
                            <a href="{{ $item->url }}" target="_blank" rel="noopener nofollow"
                               class="line-clamp-2 text-sm leading-snug text-slate-700 transition hover:text-indigo-600">
                                {{ $item->title }}
                            </a>
                        @else
                            <p class="line-clamp-2 text-sm leading-snug text-slate-700">{{ $item->title }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        <p class="mt-3 text-[11px] text-slate-400">
            更新于 {{ $previewPlatform->lastUpdatedAt()?->format('m-d H:i') ?? '—' }}
            · <a href="{{ $previewPlatform->url() }}" class="text-indigo-600 hover:underline">查看完整榜单</a>
        </p>
    </section>
@endif