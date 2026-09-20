@extends('layouts.admin')

@section('title', '分类管理')
@section('heading', '分类管理')
@section('subheading', '共 ' . $nodes->count() . ' 个分类（支持多级）')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">分类支持多级层级，前台会按层级展示面包屑与子分类。</p>
        <p class="mt-1.5">
            顶级分类可作为首页筛选项；访问某个父分类时，会同时列出其所有子分类下的文章。
            删除父分类时，子分类会自动变为顶级分类。
        </p>
    </div>

    <div class="mt-5 flex justify-end">
        <a href="{{ route('admin.categories.create') }}"
           class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
            + 新建分类
        </a>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">名称</th>
                        <th class="px-5 py-3 font-semibold">别名</th>
                        <th class="px-5 py-3 font-semibold">描述</th>
                        <th class="px-5 py-3 font-semibold">文章数</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($nodes as $node)
                        @php
                            $category = $node['category'];
                        @endphp
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-2" style="padding-left: {{ $node['depth'] * 1.25 }}rem">
                                    @if ($node['depth'] > 0)
                                        <span class="text-slate-300">└</span>
                                    @endif
                                    <a href="{{ route('admin.categories.edit', $category) }}"
                                       class="font-medium text-slate-800 hover:text-indigo-600 {{ $node['depth'] > 0 ? 'font-normal text-slate-600' : '' }}">
                                        {{ $category->name }}
                                    </a>
                                    @if ($category->children_count > 0)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] text-slate-500">
                                            {{ $category->children_count }} 个子分类
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-500">/{{ $category->slug }}</td>
                            <td class="max-w-xs truncate px-5 py-4 text-slate-500">{{ $category->description ?: '—' }}</td>
                            <td class="px-5 py-4 text-slate-500">
                                {{ $category->posts_count }}
                                @if ($node['posts_total'] !== $category->posts_count)
                                    <span class="text-xs text-slate-400">（含子分类 {{ $node['posts_total'] }}）</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('categories.show', $category) }}" target="_blank"
                                       class="text-slate-400 transition hover:text-indigo-600">查看</a>
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST"
                                          onsubmit="return confirm('删除分类「{{ $category->name }}」？其下文章会变为未分类，子分类会变为顶级分类。');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center text-slate-400">
                                还没有分类，先创建一个吧。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
