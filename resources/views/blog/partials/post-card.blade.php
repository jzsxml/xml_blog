@php
    $showCategory = $showCategory ?? true;
@endphp

<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
    <a href="{{ route('posts.show', $post) }}" tabindex="-1" aria-hidden="true"
       class="relative block aspect-[16/10] w-full overflow-hidden bg-gradient-to-br from-indigo-500 via-violet-500 to-sky-400">
        @if ($post->coverUrl())
            <img src="{{ $post->coverUrl() }}" alt="" width="640" height="400"
                 loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <div class="absolute inset-0 bg-gradient-to-br from-indigo-600/80 via-violet-600/70 to-sky-500/60" aria-hidden="true"></div>
        @endif
    </a>

    <div class="flex flex-1 flex-col gap-2.5 p-5">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-400">
            @if ($showCategory)
                @if ($post->category)
                    <a href="{{ route('categories.show', $post->category) }}"
                       class="rounded-full bg-indigo-50 px-2.5 py-1 font-medium text-indigo-600 transition hover:bg-indigo-100">
                        {{ $post->category->name }}
                    </a>
                @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-500">未分类</span>
                @endif
            @endif
            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $post->published_at?->format('Y-m-d') }}</time>
            <span class="text-slate-300">·</span>
            <span>{{ number_format($post->views) }} 阅读</span>
        </div>

        <h3 class="text-lg font-semibold leading-snug text-slate-900">
            <a href="{{ route('posts.show', $post) }}" class="transition group-hover:text-indigo-600">{{ $post->title }}</a>
        </h3>

        <p class="line-clamp-3 flex-1 text-sm leading-relaxed text-slate-500">
            {{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 90) }}
        </p>

        @if ($post->tags->isNotEmpty())
            <div class="flex flex-wrap gap-1.5">
                @foreach ($post->tags->take(3) as $tag)
                    <a href="{{ route('tags.show', $tag) }}"
                       class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                        #{{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif

        <div class="mt-auto flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-400">
            <span class="truncate">{{ $post->author?->name ?? '匿名' }}</span>
            <span class="shrink-0 font-medium text-indigo-600 opacity-0 transition group-hover:opacity-100">阅读 →</span>
        </div>
    </div>
</article>
