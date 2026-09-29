@extends('layouts.admin')

@section('title', '标签管理')
@section('heading', '标签管理')
@section('subheading', '共 ' . $tags->count() . ' 个标签')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">标签用于跨分类标记文章主题，一篇文章可以有多个标签。</p>
        <p class="mt-1.5">
            编辑文章时可直接输入标签，多个标签用逗号分隔，未存在的标签会自动创建；
            删除标签只会解除与文章的关联，不会删除文章。
        </p>
    </div>

    <div class="mt-5 flex justify-end">
        <a href="{{ route('admin.tags.create') }}"
           class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
            + 新建标签
        </a>
    </div>

    @include('admin.partials.bulk-toolbar', [
        'bulkFormId' => 'tags-bulk',
        'bulkDeleteUrl' => route('admin.tags.bulk-destroy'),
        'bulkUnit' => '个',
        'bulkItemName' => '标签',
        'bulkConfirm' => '删除后不可恢复，相关文章、资源与收藏不会被删除，只会解除关联。',
    ])

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[40rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="w-10 px-5 py-3">
                            <input type="checkbox" data-bulk-all aria-label="全选本页"
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                        </th>
                        <th class="px-5 py-3 font-semibold">名称</th>
                        <th class="px-5 py-3 font-semibold">标识</th>
                        <th class="px-5 py-3 font-semibold">文章数</th>
                        <th class="px-5 py-3 font-semibold">更新时间</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tags as $tag)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <input type="checkbox" form="tags-bulk" name="ids[]" value="{{ $tag->id }}"
                                       data-bulk-item aria-label="选择「{{ $tag->name }}」"
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.tags.edit', $tag) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                    {{ $tag->name }}
                                </a>
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-500">/tags/{{ $tag->slug }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $tag->posts_count }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $tag->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('tags.show', $tag) }}" target="_blank"
                                       class="text-slate-400 transition hover:text-indigo-600">查看</a>
                                    <a href="{{ route('admin.tags.edit', $tag) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.tags.destroy', $tag) }}" method="POST"
                                          onsubmit="return confirm('删除标签「{{ $tag->name }}」？相关文章不会被删除。');">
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
                                还没有标签，可以在编辑文章时直接输入创建。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
