@extends('layouts.admin')

@php
    $isEdit = $block->exists;
@endphp

@section('title', $isEdit ? '编辑区块' : '新建区块')
@section('heading', $isEdit ? '编辑区块' : '新建区块')
@section('subheading', $isEdit ? $block->name : '填写名称、显示位置与片段内容')

@section('content')
    <form action="{{ $isEdit ? route('admin.blocks.update', $block) : route('admin.blocks.store') }}" method="POST"
          class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem]">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="name" class="mb-1.5 block text-sm font-medium text-slate-600">名称 <span class="text-rose-500">*</span></label>
                    <input id="name" type="text" name="name" value="{{ old('name', $block->name) }}" required
                           placeholder="例如：文章底部广告"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                </div>

                <div>
                    <label for="slug" class="mb-1.5 block text-sm font-medium text-slate-600">标识（slug）</label>
                    <input id="slug" type="text" name="slug" value="{{ old('slug', $block->slug) }}" placeholder="留空则根据名称自动生成"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 font-mono text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">用于模板中调用：@block('标识')</p>
                </div>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="type" class="mb-1.5 block text-sm font-medium text-slate-600">内容类型</label>
                    <select id="type" name="type"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        @foreach (\App\Models\Block::TYPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('type', $block->type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="position" class="mb-1.5 block text-sm font-medium text-slate-600">显示位置</label>
                    <select id="position" name="position"
                            class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                        @foreach (\App\Models\Block::POSITIONS as $value => $label)
                            <option value="{{ $value }}" @selected(old('position', $block->position) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-400">同一位置有多个区块时，按排序从小到大依次输出。</p>
                </div>
            </div>

            <div>
                <label for="content" class="mb-1.5 block text-sm font-medium text-slate-600">内容代码 <span class="text-rose-500">*</span></label>
                <textarea id="content" name="content" rows="14" required spellcheck="false"
                          placeholder="粘贴广告代码或 HTML 片段，例如：&#10;<ins class=&quot;adsbygoogle&quot; ...></ins>&#10;<script>...</script>"
                          class="w-full rounded-xl border border-slate-200 p-3.5 font-mono text-[13px] leading-relaxed outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">{{ old('content', $block->content) }}</textarea>
                <p class="mt-1.5 text-xs text-slate-400">
                    HTML 类型会原样输出到前台（可包含 &lt;script&gt;）；纯文本类型会自动转义并保留换行。
                </p>
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-sm font-medium text-slate-600">备注</label>
                <input id="description" type="text" name="description" value="{{ old('description', $block->description) }}"
                       placeholder="仅后台可见，例如：投放截止 2026-12-31"
                       class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            </div>
        </div>

        <aside class="space-y-5">
            <div class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <label class="flex items-start gap-2.5 rounded-xl bg-slate-50 px-3.5 py-3 text-sm text-slate-600">
                    <input id="is_enabled" type="checkbox" name="is_enabled" value="1"
                           @checked(old('is_enabled', $block->is_enabled))
                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                    <span>
                        启用该区块
                        <span class="mt-0.5 block text-xs text-slate-400">停用后前台不再输出，配置会保留。</span>
                    </span>
                </label>

                <div>
                    <label for="sort_order" class="mb-1.5 block text-sm font-medium text-slate-600">排序</label>
                    <input id="sort_order" type="number" name="sort_order" min="0" max="999"
                           value="{{ old('sort_order', $block->sort_order ?? 0) }}"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
                    <p class="mt-1 text-xs text-slate-400">数值越小越靠前。</p>
                </div>
            </div>

            <div class="space-y-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-indigo-700">
                    {{ $isEdit ? '保存修改' : '创建区块' }}
                </button>
                <a href="{{ route('admin.blocks.index') }}"
                   class="block w-full rounded-xl border border-slate-200 px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-50">
                    返回列表
                </a>

                @if ($isEdit)
                    <div class="border-t border-slate-100 pt-3 text-xs text-slate-400">
                        <p>创建时间：{{ $block->created_at?->format('Y-m-d H:i') }}</p>
                        <p>更新时间：{{ $block->updated_at?->format('Y-m-d H:i') }}</p>
                    </div>
                @endif
            </div>

            <div class="space-y-2 rounded-2xl border border-slate-200 bg-white p-5 text-xs leading-relaxed text-slate-500">
                <p class="text-sm font-medium text-slate-700">相关页面位置</p>
                <p>· 全站顶部 / 页脚：所有前台页面（含工具页）</p>
                <p>· 首页列表底部：文章列表页</p>
                <p>· 文章顶部 / 底部 / 侧栏：文章详情页</p>
                <p>· 单页底部：/p/{slug} 与 /about</p>
                <p>· 工具页顶部：/tools 及其子页面</p>
            </div>
        </aside>
    </form>
@endsection
