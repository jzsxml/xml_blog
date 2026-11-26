<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Support\AdminAnalytics;
use App\Support\AdminCsvExporter;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'records' => $this->filteredQuery($request)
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
            'toolTrend' => AdminAnalytics::toolDailyTrend(14),
            'toolUsage' => AdminAnalytics::toolUsageRank(12),
        ]);
    }

    /**
     * 导出当前筛选下的工具记录（最多 5000 条，不含完整 result JSON）。
     */
    public function export(Request $request): StreamedResponse
    {
        $filename = 'tool-records-'.now()->format('Y-m-d-His').'.csv';

        $rows = $this->filteredQuery($request)
            ->orderByDesc('id')
            ->limit(5000)
            ->lazy()
            ->map(fn (ToolRecord $record): array => [
                $record->created_at?->format('Y-m-d H:i:s') ?? '',
                $record->toolLabel(),
                $record->ip,
                $record->status === 'success' ? '成功' : '失败',
                $record->label(),
                $record->message ?? '',
            ]);

        return AdminCsvExporter::download($filename, [
            '时间',
            '工具',
            'IP',
            '状态',
            '输入/标题',
            '说明',
        ], $rows);
    }

    protected function filteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('q', ''));
        $tool = (string) $request->query('tool', '');
        $tool = array_key_exists($tool, ToolRecord::TOOLS) ? $tool : null;
        $status = $request->query('status');
        $status = in_array($status, ['success', 'failed'], true) ? $status : null;

        return ToolRecord::query()
            ->tool($tool)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->search($search);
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
