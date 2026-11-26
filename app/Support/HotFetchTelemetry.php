<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * 记录最近一次 hot:fetch 报告，供后台查看采集健康。
 */
final class HotFetchTelemetry
{
    public const CACHE_KEY = 'hot:fetch:last_report';

    /**
     * @param  array<string, array{status: string, count: int, message?: string}>  $report
     */
    public static function remember(array $report, ?string $trigger = null): void
    {
        if ($report === []) {
            return;
        }

        $failed = collect($report)->filter(
            fn (array $row): bool => in_array($row['status'] ?? '', ['failed', 'empty'], true),
        );

        Cache::put(self::CACHE_KEY, [
            'finished_at' => now()->toIso8601String(),
            'trigger' => $trigger,
            'total' => count($report),
            'ok' => collect($report)->where('status', 'ok')->count(),
            'failed' => $failed->count(),
            'skipped' => collect($report)->where('status', 'skipped')->count(),
            'platforms' => $report,
        ], now()->addDays(7));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function last(): ?array
    {
        $payload = Cache::get(self::CACHE_KEY);

        return is_array($payload) ? $payload : null;
    }
}