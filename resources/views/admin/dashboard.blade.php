@extends('layouts.admin')

@section('title', '仪表盘')
@section('heading', '仪表盘')
@section('subheading', '内容概览 · 访客与工具运营报表')

@section('content')
    @if ($hotFetchAlert || $feedbackPending > 0)
        <div class="mb-5 space-y-2">
            @if ($hotFetchAlert)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                    <p>最近一轮热榜采集有 {{ (int) ($lastHotFetch['failed'] ?? 0) }} 个平台失败或空结果，请查看热榜管理或 <code class="rounded bg-white px-1 text-xs">storage/logs/hot-fetch.log</code>。</p>
                    <a href="{{ route('admin.hot-platforms.index') }}" class="shrink-0 font-medium text-rose-700 underline">热榜管理 →</a>
                </div>
            @endif
            @if ($feedbackPending > 0)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    <p>有 <strong>{{ $feedbackPending }}</strong> 条工具问题反馈待处理。</p>
                    <a href="{{ route('admin.tool-feedbacks.index', ['status' => 'pending']) }}" class="shrink-0 font-medium text-amber-800 underline">去处理 →</a>
                </div>
            @endif
        </div>
    @endif
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @php
            $cards = [
                ['label' => '文章总数', 'value' => $stats['total'], 'hint' => "已发布 {$stats['published']} · 草稿 {$stats['draft']}", 'color' => 'from-indigo-500 to-violet-500'],
                ['label' => '已发布', 'value' => $stats['published'], 'hint' => '对外可见的文章', 'color' => 'from-emerald-500 to-teal-500'],
                ['label' => '今日访客', 'value' => $stats['visitsToday'], 'hint' => "累计访问 {$stats['visitsTotal']} 次", 'color' => 'from-lime-500 to-emerald-500'],
                ['label' => '累计阅读', 'value' => $stats['views'], 'hint' => '全部文章浏览量', 'color' => 'from-amber-500 to-orange-500'],
                ['label' => '资源下载', 'value' => $stats['resources'], 'hint' => "累计下载 {$stats['downloads']} 次", 'color' => 'from-sky-500 to-blue-500'],
                ['label' => '分类数量', 'value' => $stats['categories'], 'hint' => '支持多级分类', 'color' => 'from-cyan-500 to-sky-500'],
                ['label' => '单页数量', 'value' => $stats['pages'], 'hint' => '关于、联系等固定页', 'color' => 'from-rose-500 to-pink-500'],
                ['label' => '区块数量', 'value' => $stats['blocks'], 'hint' => "启用 {$stats['blocksEnabled']} 个", 'color' => 'from-fuchsia-500 to-purple-500'],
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
            'title' => '前台访客 · 近 14 日（真人）',
            'series' => $visitTrend,
            'barClass' => 'from-emerald-500 to-teal-400',
        ])
        @include('admin.partials.trend-bars', [
            'title' => '工具调用 · 近 14 日',
            'series' => $toolTrend,
            'barClass' => 'from-sky-500 to-indigo-400',
        ])
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @php
            $pathRows = $topPaths->map(fn ($row) => ['label' => $row->path, 'value' => (int) $row->hits]);
            $toolRows = $toolUsage->map(fn ($row) => [
                'label' => \App\Models\ToolRecord::TOOLS[$row->tool] ?? $row->tool,
                'value' => (int) $row->total,
                'extra' => (int) $row->failed > 0 ? '失败 '.(int) $row->failed : null,
            ]);
        @endphp
        @include('admin.partials.ranked-bars', [
            'title' => '热门入口页 · 近 7 日',
            'rows' => $pathRows,
            'suffix' => ' 次',
        ])
        @include('admin.partials.ranked-bars', [
            'title' => '工具调用排行 · 全量',
            'rows' => $toolRows,
            'suffix' => ' 次',
        ])
    </div>

    <div class="mt-6 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('admin.visits.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">访客明细 →</a>
        <a href="{{ route('admin.visits.export') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">导出访客 CSV</a>
        <a href="{{ route('admin.tool-records.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">工具记录 →</a>
        <a href="{{ route('admin.tool-records.export') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">导出工具记录 CSV</a>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-800">最近更新</h2>
                <a href="{{ route('admin.posts.index') }}" class="text-sm font-medium text-indigo-600 hover:underline">全部文章</a>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse ($latestPosts as $post)
                    <li class="flex items-center justify-between gap-4 px-5 py-3.5">
                        <div class="min-w-0">
                            <a href="{{ route('admin.posts.edit', $post) }}" class="block truncate text-sm font-medium text-slate-700 hover:text-indigo-600">
                                {{ $post->title }}
                            </a>
                            <p class="mt-0.5 text-xs text-slate-400">
                                {{ $post->category?->name ?? '未分类' }} · {{ $post->updated_at->format('Y-m-d H:i') }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium {{ $post->status === 'published' ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                            {{ $post->status === 'published' ? '已发布' : '草稿' }}
                        </span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-400">还没有文章，先写一篇吧。</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <header class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-800">阅读排行</h2>
                <a href="{{ route('admin.posts.create') }}" class="text-sm font-medium text-indigo-600 hover:underline">写新文章</a>
            </header>
            <ul class="divide-y divide-slate-100">
                @forelse ($topPosts as $index => $post)
                    <li class="flex items-center gap-4 px-5 py-3.5">
                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg bg-slate-100 text-xs font-semibold text-slate-500">
                            {{ $index + 1 }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('admin.posts.edit', $post) }}" class="block truncate text-sm font-medium text-slate-700 hover:text-indigo-600">
                                {{ $post->title }}
                            </a>
                            <p class="mt-0.5 text-xs text-slate-400">{{ $post->category?->name ?? '未分类' }}</p>
                        </div>
                        <span class="shrink-0 text-sm text-slate-400">{{ $post->views }} 次</span>
                    </li>
                @empty
                    <li class="px-5 py-10 text-center text-sm text-slate-400">暂无数据。</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
