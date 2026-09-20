<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 工具使用记录（前台）：按访客自己的 IP 返回最近记录，供「最近解析 / 最近查询」使用。
 *
 * 只返回同一 IP 的记录，因此不需要登录也不会串到别人的记录；
 * 记录里带完整的返回结果，点击历史项即可直接回放，无需再次请求平台。
 */
class RecordController extends Controller
{
    /**
     * 记录列表。
     *
     * GET /api/tools/records?tool=ip&limit=8
     */
    public function index(Request $request): JsonResponse
    {
        $tool = (string) $request->query('tool', '');

        if (! array_key_exists($tool, ToolRecord::TOOLS)) {
            return response()->json([
                'message' => '不支持的工具类型。',
                'tools' => array_keys(ToolRecord::TOOLS),
            ], 422);
        }

        $ip = (string) $request->ip();
        $records = ToolRecord::forIp($tool, $ip, (int) $request->integer('limit', 8));

        return response()->json([
            'tool' => $tool,
            'tool_label' => ToolRecord::TOOLS[$tool],
            'total' => ToolRecord::query()->where('tool', $tool)->where('ip', $ip)->count(),
            'records' => $records->map(fn (ToolRecord $record) => [
                'id' => $record->id,
                'input' => $record->input,
                'title' => $record->label(),
                'status' => $record->status,
                'message' => $record->message,
                'summary' => $record->summary(),
                'created_at' => $record->created_at?->toIso8601String(),
                'created_at_text' => $record->created_at?->format('m-d H:i'),
                'result' => $record->result,
            ])->all(),
        ]);
    }

    /**
     * 清空自己在该工具下的记录。
     *
     * DELETE /api/tools/records?tool=ip
     */
    public function destroy(Request $request): JsonResponse
    {
        $tool = (string) $request->query('tool', '');

        if (! array_key_exists($tool, ToolRecord::TOOLS)) {
            return response()->json(['message' => '不支持的工具类型。'], 422);
        }

        $deleted = ToolRecord::query()
            ->where('tool', $tool)
            ->where('ip', (string) $request->ip())
            ->delete();

        return response()->json([
            'tool' => $tool,
            'deleted' => $deleted,
            'message' => $deleted > 0 ? "已清空 {$deleted} 条记录。" : '没有可清空的记录。',
        ]);
    }
}
