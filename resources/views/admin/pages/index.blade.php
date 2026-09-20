@extends('layouts.admin')

@section('title', '单页管理')
@section('heading', '单页管理')
@section('subheading', '共 ' . $pages->count() . ' 个单页')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">单页用于维护「关于我们」「联系我们」这类固定内容，支持富文本编辑。</p>
        <p class="mt-1.5">
            别名为 <code class="rounded bg-white px-1.5 py-0.5 text-xs">about</code> 的单页会同时对应前台
            <code class="rounded bg-white px-1.5 py-0.5 text-xs">/about</code>；
            勾选「显示在导航」的单页会自动加入前台顶部导航，导航顺序由「排序」决定。
        </p>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-400">单页访问地址：<code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">/p/{别名}</code></p>
        <a href="{{ route('admin.pages.create') }}"
           class="inline-flex shrink-0 items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
            + 新建单页
        </a>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">标题</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 font-semibold">导航</th>
                        <th class="px-5 py-3 font-semibold">排序</th>
                        <th class="px-5 py-3 font-semibold">更新时间</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pages as $page)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.pages.edit', $page) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                    {{ $page->title }}
                                </a>
                                <p class="mt-1 text-xs text-slate-400">
                                    /p/{{ $page->slug }}
                                    @if ($page->slug === 'about')
                                        <span class="ml-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] text-indigo-600">对应 /about</span>
                                    @endif
                                </p>
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $page->isPublished() ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ \App\Models\Page::STATUSES[$page->status] ?? $page->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                {!! $page->show_in_nav
                                    ? '<span class="text-emerald-600">显示</span>'
                                    : '<span class="text-slate-400">隐藏</span>' !!}
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $page->sort_order }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $page->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    @if ($page->isPublished())
                                        <a href="{{ route('pages.show', $page) }}" target="_blank" class="text-slate-400 transition hover:text-indigo-600">预览</a>
                                    @endif
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.pages.destroy', $page) }}" method="POST"
                                          onsubmit="return confirm('确定要删除单页《{{ $page->title }}》吗？');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center text-slate-400">
                                还没有单页，
                                <a href="{{ route('admin.pages.create') }}" class="font-medium text-indigo-600 hover:underline">立即创建</a>
                                。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
