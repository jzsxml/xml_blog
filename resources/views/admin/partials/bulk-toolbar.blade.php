{{--
    后台列表通用「批量操作条」：勾选框用 form="{bulkFormId}" 关联到表格外的表单，
    这样不会和行内已有的「删除」表单嵌套；提交地址与请求方法由脚本按按钮切换。

    用法（在列表页的表格之前）：
        @include('admin.partials.bulk-toolbar', [
            'bulkFormId' => 'posts-bulk',
            'bulkDeleteUrl' => route('admin.posts.bulk-destroy'),
            'bulkStatusUrl' => route('admin.posts.bulk-status'),   // 没有批量状态接口时传 null
            'bulkStatusField' => 'status',
            'bulkStatusButtons' => [['value' => 'published', 'label' => '批量发布']],
            'bulkUnit' => '篇',
            'bulkItemName' => '文章',
            'bulkConfirm' => '封面图文件会一并删除。',
        ])

    另外需要配合的两处：表格首格放全选复选框
    <input type="checkbox" data-bulk-all ...>，每行首格放
    <input type="checkbox" form="{bulkFormId}" name="ids[]" value="{id}" data-bulk-item ...>。
--}}
@php
    $bulkStatusButtons = $bulkStatusButtons ?? [];
    $bulkStatusUrl = $bulkStatusUrl ?? null;
    $bulkStatusField = $bulkStatusField ?? 'status';
    $bulkUnit = $bulkUnit ?? '条';
    $bulkItemName = $bulkItemName ?? '记录';
    $bulkConfirm = $bulkConfirm ?? '';
@endphp

<form id="{{ $bulkFormId }}" action="{{ $bulkDeleteUrl }}" method="POST" class="hidden">
    @csrf
    @method('DELETE')
</form>

<div data-bulk-bar class="mt-5 hidden flex-wrap items-center gap-3 rounded-2xl border border-indigo-200 bg-indigo-50/70 px-4 py-3 text-sm">
    <span class="text-indigo-700">
        已选 <span data-bulk-count class="font-semibold">0</span> {{ $bulkUnit }}
    </span>

    <div class="ml-auto flex flex-wrap items-center gap-2">
        @foreach ($bulkStatusButtons as $button)
            <button type="button" data-bulk-status="{{ $button['value'] }}"
                    class="rounded-xl border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-600 transition hover:border-indigo-300 hover:text-indigo-600">
                {{ $button['label'] }}
            </button>
        @endforeach

        <button type="button" data-bulk-action="destroy"
                class="rounded-xl border border-rose-200 bg-white px-3.5 py-1.5 text-sm font-medium text-rose-600 transition hover:border-rose-300 hover:bg-rose-50">
            批量删除
        </button>
    </div>
</div>

{{-- 原生脚本：不依赖 npm 构建，改完立即生效 --}}
<script>
    (function () {
        const form = document.getElementById(@json($bulkFormId));
        const bar = document.querySelector('[data-bulk-bar]');
        const all = document.querySelector('[data-bulk-all]');
        const counter = document.querySelector('[data-bulk-count]');
        const method = form.querySelector('[name="_method"]');
        const deleteUrl = @json($bulkDeleteUrl);
        const statusUrl = @json($bulkStatusUrl);
        const statusField = @json($bulkStatusField);
        const unit = @json($bulkUnit);
        const itemName = @json($bulkItemName);
        const extraTip = @json($bulkConfirm);

        const boxes = () => Array.from(document.querySelectorAll('[data-bulk-item]'));
        const checked = () => boxes().filter((box) => box.checked);

        function sync() {
            const total = boxes().length;
            const count = checked().length;

            if (counter) {
                counter.textContent = count;
            }

            // 未勾选时整条操作栏收起，避免误点
            if (bar) {
                bar.classList.toggle('hidden', count === 0);
                bar.classList.toggle('flex', count > 0);
            }

            if (all) {
                all.checked = count > 0 && count === total;
                all.indeterminate = count > 0 && count < total;
            }
        }

        function submitAs(url, verb, value) {
            if (value !== null) {
                let input = form.querySelector('[name="' + statusField + '"]');

                if (! input) {
                    input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = statusField;
                    form.appendChild(input);
                }

                input.value = value;
            }

            form.action = url;
            method.value = verb;
            form.submit();
        }

        document.addEventListener('change', function (event) {
            if (event.target.matches('[data-bulk-all]')) {
                boxes().forEach((box) => {
                    box.checked = event.target.checked;
                });
            }

            if (event.target.matches('[data-bulk-item]') || event.target.matches('[data-bulk-all]')) {
                sync();
            }
        });

        document.addEventListener('click', function (event) {
            const destroyButton = event.target.closest('[data-bulk-action="destroy"]');
            const statusButton = event.target.closest('[data-bulk-status]');
            const count = checked().length;

            if (count === 0 || (! destroyButton && ! statusButton)) {
                return;
            }

            if (destroyButton) {
                const tip = '确定删除选中的 ' + count + ' ' + unit + itemName + '？' + extraTip;

                if (window.confirm(tip)) {
                    submitAs(deleteUrl, 'DELETE', null);
                }

                return;
            }

            if (statusUrl) {
                submitAs(statusUrl, 'PATCH', statusButton.dataset.bulkStatus);
            }
        });

        sync();
    })();
</script>
