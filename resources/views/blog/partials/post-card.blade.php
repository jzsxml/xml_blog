<article class="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
    <div class="h-36 w-full bg-gradient-to-br from-indigo-500 via-violet-500 to-sky-400">
        @if ($post->coverUrl())
            <img src="{{ $post->coverUrl() }}" alt="{{ $post->title }}" width="1200" height="675"
                 loading="lazy" decoding="async" class="h-full w-full object-cover">
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-3 p-5">
        <div class="flex items-center gap-2 text-xs">
            @if ($post->category)
                <a href="{{ route('categories.show', $post->category) }}"
                   class="rounded-full bg-indigo-50 px-2.5 py-1 font-medium text-indigo-600 transition hover:bg-indigo-100">
                    {{ $post->category->name }}
                </a>
            @else
                <span class="rounded-full bg-slate-100 px-2.5 py-1 font-medium text-slate-500">未分类</span>
            @endif
            <span class="text-slate-400">{{ $post->published_at?->format('Y-m-d') }}</span>
        </div>

        <h3 class="text-lg font-semibold leading-snug text-slate-900 transition group-hover:text-indigo-600">
            <a href="{{ route('posts.show', $post) }}">{{ $post->title }}</a>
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

        <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-400">
            <span>{{ $post->author?->name ?? '匿名' }}</span>
            <span>{{ $post->views }} 次阅读</span>
        </div>
    </div>
</article>
