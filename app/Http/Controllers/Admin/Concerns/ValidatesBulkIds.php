<?php

namespace App\Http\Controllers\Admin\Concerns;

/**
 * 后台批量操作：限制单次 ID 数量，避免超大表单拖垮数据库。
 */
trait ValidatesBulkIds
{
    /**
     * @return array<string, list<mixed>>
     */
    protected function bulkIdRules(string $label = '条目'): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function bulkIdMessages(string $label = '条目'): array
    {
        return [
            'ids.required' => "请先勾选要操作的{$label}。",
            'ids.min' => "请先勾选要操作的{$label}。",
            'ids.max' => "单次最多操作 100 条{$label}，请分批处理。",
        ];
    }
}