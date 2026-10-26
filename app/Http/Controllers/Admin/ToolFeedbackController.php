<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ToolFeedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ToolFeedbackController extends Controller
{
    /**
     * 问题反馈列表：默认只看待处理，可以按工具、状态、关键词筛选。
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        $status = in_array($status, ['pending', 'handled', 'all'], true) ? $status : 'pending';
        $tool = (string) $request->query('tool', '');
        $search = (string) $request->query('q', '');

        $feedbacks = ToolFeedback::query()
            ->when($status === 'pending', fn ($query) => $query->pending())
            ->when($status === 'handled', fn ($query) => $query->where('status', ToolFeedback::STATUS_HANDLED))
            ->forTool($tool)
            ->search($search)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.tool-feedbacks.index', [
            'feedbacks' => $feedbacks,
            'status' => $status,
            'tool' => $tool,
            'search' => $search,
            'tools' => ToolFeedback::tools(),
            'toolCounts' => ToolFeedback::query()
                ->selectRaw('tool, count(*) as total')
                ->groupBy('tool')
                ->orderByDesc('total')
                ->pluck('total', 'tool')
                ->all(),
            'summary' => [
                'total' => ToolFeedback::query()->count(),
                'pending' => ToolFeedback::query()->pending()->count(),
                'today' => ToolFeedback::query()->where('created_at', '>=', now()->startOfDay())->count(),
                'handled' => ToolFeedback::query()->where('status', ToolFeedback::STATUS_HANDLED)->count(),
            ],
        ]);
    }

    /**
     * 标记已处理 / 恢复待处理。
     */
    public function update(Request $request, ToolFeedback $feedback): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([ToolFeedback::STATUS_PENDING, ToolFeedback::STATUS_HANDLED])],
        ]);

        $handled = $data['status'] === ToolFeedback::STATUS_HANDLED;

        $feedback->update([
            'status' => $data['status'],
            'handled_at' => $handled ? ($feedback->handled_at ?? now()) : null,
        ]);

        return back()->with('status', $handled ? '已标记为处理完成。' : '已恢复为待处理。');
    }

    public function destroy(ToolFeedback $feedback): RedirectResponse
    {
        $feedback->delete();

        return back()->with('status', '反馈已删除。');
    }
}
