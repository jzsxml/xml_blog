@extends('layouts.admin')

@section('title', '区块管理')
@section('heading', '区块管理')
@section('subheading', '共 ' . $blocks->count() . ' 个区块')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">区块用于存放广告代码、统计脚本、公告等可复用片段，内容会输出到前台对应位置。</p>
        <p class="mt-1.5">
            位置插槽会自动渲染（例如「文章底部」）；
            也可以用 <code class="rounded bg-white px-1.5 py-0.5 text-xs">@block('标识')</code>
            在任意模板中按标识调用。HTML 类型的内容会原样输出，请只填入可信代码。
        </p>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-400">可用插槽：{{ implode('、', array_values(\App\Models\Block::POSITIONS)) }}</p>
        <a href="{{ route('admin.blocks.create') }}"
           class="inline-flex shrink-0 items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
            + 新建区块
        </a>
    </div>

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">名称</th>
                        <th class="px-5 py-3 font-semibold">类型</th>
                        <th class="px-5 py-3 font-semibold">显示位置</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 font-semibold">排序</th>
                        <th class="px-5 py-3 font-semibold">更新时间</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($blocks as $block)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.blocks.edit', $block) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                    {{ $block->name }}
                                </a>
                                <p class="mt-1 font-mono text-xs text-slate-400">@block('{{ $block->slug }}')</p>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ \App\Models\Block::TYPES[$block->type] ?? $block->type }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ \App\Models\Block::POSITIONS[$block->position] ?? $block->position }}
                                </span>
                            </td>
                            <td class="px-5 py-4">
                                @if ($block->is_enabled)
                                    <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-600">已启用</span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">已停用</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $block->sort_order }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $block->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.blocks.edit', $block) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.blocks.destroy', $block) }}" method="POST"
                                          onsubmit="return confirm('确定要删除区块《{{ $block->name }}》吗？');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-16 text-center text-slate-400">
                                还没有区块，
                                <a href="{{ route('admin.blocks.create') }}" class="font-medium text-indigo-600 hover:underline">立即创建</a>
                                ，例如把广告代码放到「文章底部」。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
