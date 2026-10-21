{{-- 首页文章流的单条记录：分类 + 日期 → 标题 → 摘要 → 标签（文字型，无封面；有封面时右侧补一张缩略图） --}}
<article class="group relative flex gap-4 border-b border-slate-200 py-6 first:pt-0 last:border-b-0 last:pb-0">
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
            @if ($post->category)
                <a href="{{ route('categories.show', $post->category) }}"
                   class="font-semibold uppercase tracking-wider text-indigo-600 transition hover:text-indigo-700">
                    {{ $post->category->name }}
                </a>
            @else
                <span class="font-semibold uppercase tracking-wider text-slate-400">未分类</span>
            @endif

            <span class="text-slate-400">{{ $post->published_at?->format('Y-m-d') }}</span>
            <span class="text-slate-400">{{ $post->views }} 次阅读</span>
        </div>

        <h3 class="mt-2 text-lg font-semibold leading-snug text-slate-900">
            <a href="{{ route('posts.show', $post) }}" class="transition group-hover:text-indigo-600">{{ $post->title }}</a>
        </h3>

        <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-500">
            {{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 110) }}
        </p>

        @if ($post->tags->isNotEmpty())
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($post->tags->take(4) as $tag)
                    <a href="{{ route('tags.show', $tag) }}"
                       class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                        #{{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    @if ($post->coverUrl())
        <a href="{{ route('posts.show', $post) }}" tabindex="-1" aria-hidden="true"
           class="hidden h-20 w-28 shrink-0 overflow-hidden rounded-xl bg-slate-100 sm:block">
            <img src="{{ $post->coverUrl() }}" alt="" width="1200" height="675"
                 loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        </a>
    @endif
</article>
