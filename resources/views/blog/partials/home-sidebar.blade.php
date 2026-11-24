{{-- 首页右侧栏：热门文章 / 分类统计 / 热门标签 / 后台区块插槽。
     数据由 PostController@index 一并传入（$hotPosts / $categories / $hotTags / $stats）。 --}}
<aside class="space-y-5 lg:sticky lg:top-24">
    {{-- 精简资料卡：头像与昵称已在首页顶部展示，这里只留社交图标与统计 --}}
    @include('blog.partials.profile-card', ['compact' => true])

    <section class="rounded-2xl border border-slate-200 bg-white p-5 lg:hidden">
        <h2 class="text-sm font-semibold text-slate-900">快捷入口</h2>
        <ul class="mt-3 grid grid-cols-2 gap-2 text-sm">
            <li><a href="{{ route('hot.index') }}" class="block rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-center font-medium text-slate-600 transition hover:border-indigo-200 hover:text-indigo-600">热榜</a></li>
            <li><a href="{{ route('tools.index') }}" class="block rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-center font-medium text-slate-600 transition hover:border-indigo-200 hover:text-indigo-600">工具箱</a></li>
            <li><a href="{{ route('resources.index') }}" class="block rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-center font-medium text-slate-600 transition hover:border-indigo-200 hover:text-indigo-600">资源</a></li>
            <li><a href="{{ route('bookmarks.index') }}" class="block rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-center font-medium text-slate-600 transition hover:border-indigo-200 hover:text-indigo-600">收藏</a></li>
            @if (\App\Providers\AppServiceProvider::hasMusic())
                <li class="col-span-2"><a href="{{ route('music.index') }}" class="block rounded-xl border border-indigo-100 bg-indigo-50 px-3 py-2 text-center font-medium text-indigo-700 transition hover:bg-indigo-100">音乐盒</a></li>
            @endif
        </ul>
    </section>

    @if ($hotPosts->isNotEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="flex items-center justify-between text-sm font-semibold text-slate-900">
                <span>热门文章</span>
                <span class="text-[11px] font-normal uppercase tracking-wider text-slate-400">Top 6</span>
            </h2>

            <ol class="mt-4 space-y-3.5">
                @foreach ($hotPosts as $index => $item)
                    <li class="flex gap-3">
                        <span class="mt-0.5 w-5 shrink-0 text-center text-sm font-bold
                                     {{ $index < 3 ? 'text-indigo-600' : 'text-slate-300' }}">
                            {{ $index + 1 }}
                        </span>

                        <div class="min-w-0">
                            <a href="{{ route('posts.show', $item) }}"
                               class="line-clamp-2 text-sm leading-snug text-slate-700 transition hover:text-indigo-600">
                                {{ $item->title }}
                            </a>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ $item->category?->name ?? '未分类' }} · {{ $item->views }} 次阅读
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif

    @if ($categories->isNotEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">分类统计</h2>

            <ul class="mt-4 space-y-0.5 text-sm">
                @foreach ($categories as $node)
                    <li>
                        <a href="{{ route('home', ['category' => $node['category']->id]) }}"
                           class="flex items-center justify-between rounded-lg px-2.5 py-2 text-slate-600 transition hover:bg-slate-50 hover:text-indigo-600 {{ (int) $activeCategory === $node['category']->id ? 'bg-indigo-50 font-medium text-indigo-600' : '' }}">
                            <span class="min-w-0 truncate">{{ $node['category']->name }}</span>
                            <span class="shrink-0 text-xs text-slate-400">{{ $node['posts_total'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($hotTags->isNotEmpty())
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-400">热门标签</h2>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @foreach ($hotTags as $tag)
                    <a href="{{ route('tags.show', $tag) }}"
                       class="rounded-full bg-slate-100 px-2.5 py-1 text-xs text-slate-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                        {{ $tag->name }}
                        <span class="ml-0.5 text-[10px] opacity-70">{{ $tag->posts_count }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 公告 / 广告位：由后台「区块管理 → 首页侧栏」维护 --}}
    <x-blocks position="home_sidebar" class="space-y-4 break-words [&_img]:h-auto [&_img]:max-w-full" />
</aside>
