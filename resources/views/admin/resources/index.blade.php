@extends('layouts.admin')

@section('title', '资源管理')
@section('heading', '资源管理')
@section('subheading', '共 ' . $resources->total() . ' 个文件 · 累计下载 ' . $totalDownloads . ' 次')

@section('content')
    <div class="rounded-2xl border border-indigo-100 bg-indigo-50/70 px-5 py-4 text-sm leading-relaxed text-indigo-700">
        <p class="font-medium">可上传文档、压缩包、安装程序、PDF 等任意格式文件，前台在「资源下载」页面提供给访客下载。</p>
        <p class="mt-1.5">
            文件保存在非公开目录（storage/app/private/resources），只能通过下载接口以附件形式下发，不会在服务器上执行；
            单个文件上限 {{ round($maxSizeKb / 1024) }} MB，采用分片上传（每片 2 MB），不再受 php.ini 的
            <code class="rounded bg-white px-1.5 py-0.5 text-xs">upload_max_filesize</code> 限制，
            需要更大可在 <code class="rounded bg-white px-1.5 py-0.5 text-xs">config/resources.php</code> 调整。
        </p>
    </div>

    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <form action="{{ route('admin.resources.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="搜索名称或文件名…"
                   class="w-56 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm outline-none transition focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100">
            <button type="submit" class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-medium text-white transition hover:bg-slate-900">
                搜索
            </button>
            @if ($search)
                <a href="{{ route('admin.resources.index') }}" class="text-sm text-slate-400 hover:text-slate-600">重置</a>
            @endif
        </form>

        <a href="{{ route('admin.resources.create') }}"
           class="inline-flex shrink-0 items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">
            + 上传资源
        </a>
    </div>

    @include('admin.partials.bulk-toolbar', [
        'bulkFormId' => 'resources-bulk',
        'bulkDeleteUrl' => route('admin.resources.bulk-destroy'),
        'bulkStatusUrl' => route('admin.resources.bulk-status'),
        'bulkStatusButtons' => [
            ['value' => 'published', 'label' => '批量发布'],
            ['value' => 'draft', 'label' => '批量隐藏'],
        ],
        'bulkUnit' => '个',
        'bulkItemName' => '资源',
        'bulkConfirm' => '删除后不可恢复，已上传的文件会一并清理。',
    ])

    <div class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[56rem] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="w-10 px-5 py-3">
                            <input type="checkbox" data-bulk-all aria-label="全选本页"
                                   class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                        </th>
                        <th class="px-5 py-3 font-semibold">资源</th>
                        <th class="px-5 py-3 font-semibold">类型</th>
                        <th class="px-5 py-3 font-semibold">大小</th>
                        <th class="px-5 py-3 font-semibold">下载</th>
                        <th class="px-5 py-3 font-semibold">状态</th>
                        <th class="px-5 py-3 font-semibold">排序</th>
                        <th class="px-5 py-3 font-semibold">更新时间</th>
                        <th class="px-5 py-3 text-right font-semibold">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($resources as $resource)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <input type="checkbox" form="resources-bulk" name="ids[]" value="{{ $resource->id }}"
                                       data-bulk-item aria-label="选择《{{ $resource->title }}》"
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-400">
                            </td>
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.resources.edit', $resource) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                                    {{ $resource->title }}
                                </a>
                                <p class="mt-1 max-w-xs truncate font-mono text-xs text-slate-400">
                                    {{ $resource->original_name ?: $resource->netdisk_url }}
                                </p>
                                @if ($resource->tags->isNotEmpty())
                                    <div class="mt-1.5 flex flex-wrap gap-1">
                                        @foreach ($resource->tags as $tag)
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] text-indigo-600">{{ $tag->name }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600">
                                    {{ $resource->iconLabel() }} · {{ $resource->typeLabel() }}
                                </span>
                                <p class="mt-1 text-xs {{ $resource->isNetdisk() ? 'text-sky-600' : 'text-slate-400' }}">
                                    {{ $resource->providerLabel() }}
                                </p>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $resource->sizeText() }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $resource->downloads }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-medium {{ $resource->isPublished() ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ \App\Models\Resource::STATUSES[$resource->status] ?? $resource->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-500">{{ $resource->sort_order }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $resource->updated_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('admin.resources.download', $resource) }}"
                                       class="text-slate-400 transition hover:text-indigo-600">下载</a>
                                    <a href="{{ route('admin.resources.edit', $resource) }}" class="text-indigo-600 hover:underline">编辑</a>
                                    <form action="{{ route('admin.resources.destroy', $resource) }}" method="POST"
                                          onsubmit="return confirm('删除资源《{{ $resource->title }}》？文件会一并删除。');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-500 transition hover:text-rose-600 hover:underline">删除</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-5 py-16 text-center text-slate-400">
                                还没有资源，
                                <a href="{{ route('admin.resources.create') }}" class="font-medium text-indigo-600 hover:underline">立即上传</a>
                                。
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6">
        {{ $resources->links() }}
    </div>
@endsection
