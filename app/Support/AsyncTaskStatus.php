<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * 短时异步任务状态（存 Cache，供前端轮询）。
 */
class AsyncTaskStatus
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    protected static function key(string $taskId): string
    {
        return 'async-task:'.Str::lower($taskId);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    public static function start(string $taskId, string $kind, string $ownerHash, int $ttlSeconds = 900, array $extra = []): void
    {
        Cache::put(self::key($taskId), [
            'status' => self::STATUS_PENDING,
            'kind' => $kind,
            'owner' => $ownerHash,
            'message' => null,
            'ok' => null,
            'result' => null,
            ...$extra,
        ], max(60, $ttlSeconds));
    }

    /**
     * @param  array<string, mixed>|null  $result
     */
    public static function finish(string $taskId, bool $ok, string $message, ?array $result = null): void
    {
        $payload = Cache::get(self::key($taskId));

        if (! is_array($payload)) {
            return;
        }

        $ttl = max(60, (int) config('queue.async_task_result_ttl', 600));

        Cache::put(self::key($taskId), [
            ...$payload,
            'status' => $ok ? self::STATUS_DONE : self::STATUS_FAILED,
            'ok' => $ok,
            'message' => $message,
            'result' => $result,
        ], $ttl);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $taskId): ?array
    {
        $payload = Cache::get(self::key($taskId));

        return is_array($payload) ? $payload : null;
    }

    public static function assertOwner(?array $payload, string $ownerHash): bool
    {
        return is_array($payload) && ($payload['owner'] ?? '') === $ownerHash;
    }
}
