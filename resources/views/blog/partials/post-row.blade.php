{{-- 首页文章列表单条：卡片式布局，大屏显示封面缩略图 --}}
<article class="group relative flex flex-col gap-3 rounded-2xl border border-transparent bg-white p-4 transition hover:border-indigo-100 hover:shadow-sm sm:flex-row sm:gap-5 sm:p-5">
    @if ($post->coverUrl())
        <a href="{{ route('posts.show', $post) }}" tabindex="-1" aria-hidden="true"
           class="order-first block aspect-[16/10] w-full shrink-0 overflow-hidden rounded-xl bg-slate-100 sm:order-last sm:aspect-auto sm:h-24 sm:w-36">
            <img src="{{ $post->coverUrl() }}" alt="" width="320" height="180"
                 loading="lazy" decoding="async"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105">
        </a>
    @endif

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

            <time datetime="{{ $post->published_at?->toDateString() }}" class="text-slate-400">
                {{ $post->published_at?->format('Y-m-d') }}
            </time>
            <span class="text-slate-400">{{ number_format($post->views) }} 阅读</span>
        </div>

        <h3 class="mt-2 text-lg font-semibold leading-snug text-slate-900">
            <a href="{{ route('posts.show', $post) }}" class="transition group-hover:text-indigo-600">
                <span class="absolute inset-0 sm:hidden" aria-hidden="true"></span>
                {{ $post->title }}
            </a>
        </h3>

        <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-500">
            {{ $post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($post->content), 120) }}
        </p>

        @if ($post->tags->isNotEmpty())
            <div class="relative mt-3 flex flex-wrap gap-1.5">
                @foreach ($post->tags->take(4) as $tag)
                    <a href="{{ route('tags.show', $tag) }}"
                       class="relative z-[1] rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                        #{{ $tag->name }}
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</article>