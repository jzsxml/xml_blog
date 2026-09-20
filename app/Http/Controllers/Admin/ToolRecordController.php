<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ToolRecordController extends Controller
{
    /**
     * 工具使用记录：按工具 / 状态筛选 + 关键词搜索。
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $tool = (string) $request->query('tool', '');
        $tool = array_key_exists($tool, ToolRecord::TOOLS) ? $tool : null;
        $status = $request->query('status');
        $status = in_array($status, ['success', 'failed'], true) ? $status : null;

        return view('admin.tool-records.index', [
            'records' => ToolRecord::query()
                ->tool($tool)
                ->when($status, fn ($query) => $query->where('status', $status))
                ->search($search)
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString(),
            'search' => $search,
            'tool' => $tool,
            'status' => $status,
            'tools' => ToolRecord::TOOLS,
            'toolCounts' => ToolRecord::query()
                ->selectRaw('tool, count(*) as total')
                ->groupBy('tool')
                ->pluck('total', 'tool'),
            'summary' => [
                'total' => ToolRecord::query()->count(),
                'today' => ToolRecord::query()->where('created_at', '>=', today())->count(),
                'failed' => ToolRecord::query()->where('status', 'failed')->count(),
                'ips' => ToolRecord::query()->distinct()->count('ip'),
            ],
        ]);
    }

    /**
     * 删除单条记录。
     */
    public function destroy(ToolRecord $toolRecord): RedirectResponse
    {
        $toolRecord->delete();

        return redirect()
            ->route('admin.tool-records.index')
            ->with('success', '该条工具记录已删除。');
    }

    /**
     * 清空全部工具记录。
     */
    public function clear(): RedirectResponse
    {
        $deleted = ToolRecord::query()->delete();

        return redirect()
            ->route('admin.tool-records.index')
            ->with('success', "已清空 {$deleted} 条工具记录。");
    }
}
