<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\VideoParseGuard;
use App\Support\AsyncTaskStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VideoTaskController extends Controller
{
    public function __invoke(Request $request, string $task, VideoParseGuard $guard): JsonResponse
    {
        $payload = AsyncTaskStatus::get($task);
        $owner = sha1((string) $request->ip());

        if (! AsyncTaskStatus::assertOwner($payload, $owner)) {
            return response()->json(['message' => '任务不存在或已过期。'], 404);
        }

        $kind = (string) ($payload['kind'] ?? '');

        if (! in_array($kind, ['bilibili-video', 'short-video'], true)) {
            return response()->json(['message' => '任务类型不匹配。'], 404);
        }

        $status = (string) ($payload['status'] ?? AsyncTaskStatus::STATUS_PENDING);

        if ($status === AsyncTaskStatus::STATUS_PENDING) {
            return response()->json([
                'status' => AsyncTaskStatus::STATUS_PENDING,
                'message' => '正在后台解析，请稍候…',
            ]);
        }

        $ok = (bool) ($payload['ok'] ?? false);
        $message = (string) ($payload['message'] ?? ($ok ? '完成' : '失败'));

        $result = is_array($payload['result'] ?? null) ? $payload['result'] : [];

        if (! $ok) {
            return response()->json([
                'status' => AsyncTaskStatus::STATUS_FAILED,
                'message' => $message,
                ...$result,
                'quota' => $guard->quota((string) $request->ip()),
            ], 422);
        }

        return response()->json([
            'status' => AsyncTaskStatus::STATUS_DONE,
            'message' => $message,
            ...$result,
            'quota' => $guard->quota((string) $request->ip()),
        ]);
    }
}
