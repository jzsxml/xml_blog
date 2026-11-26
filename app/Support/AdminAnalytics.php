<?php

namespace App\Support;

use App\Models\ToolRecord;
use App\Models\Visit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * 后台运营报表：访客趋势、入口页、工具用量（纯 SQL 聚合，无图表库依赖）。
 */
final class AdminAnalytics
{
    /**
     * @return list<array{day: string, label: string, total: int}>
     */
    public static function visitDailyTrend(int $days = 14, bool $frontOnly = true, bool $humansOnly = true): array
    {
        $days = max(1, min(90, $days));
        $since = now()->subDays($days - 1)->startOfDay();

        $query = Visit::query()->where('visited_at', '>=', $since);

        if ($frontOnly) {
            $query->where('area', Visit::AREA_FRONT);
        }

        if ($humansOnly) {
            $query->where('is_bot', false);
        }

        $dateExpr = self::dateExpression('visited_at');

        /** @var Collection<string, int> $rows */
        $rows = $query
            ->selectRaw("{$dateExpr} as day, count(*) as total")
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $result = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $since->copy()->addDays($i);
            $key = $date->format('Y-m-d');

            $result[] = [
                'day' => $key,
                'label' => $date->format('m-d'),
                'total' => (int) ($rows[$key] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * @return Collection<int, object{path: string, hits: int}>
     */
    public static function visitTopPaths(int $limit = 10, int $days = 7, bool $humansOnly = true): Collection
    {
        $query = Visit::query()
            ->where('area', Visit::AREA_FRONT)
            ->where('visited_at', '>=', now()->subDays(max(1, $days))->startOfDay());

        if ($humansOnly) {
            $query->where('is_bot', false);
        }

        return $query
            ->selectRaw('path, count(*) as hits')
            ->groupBy('path')
            ->orderByDesc('hits')
            ->limit(max(1, min(50, $limit)))
            ->get();
    }

    /**
     * @return list<array{day: string, label: string, total: int}>
     */
    public static function toolDailyTrend(int $days = 14): array
    {
        $days = max(1, min(90, $days));
        $since = now()->subDays($days - 1)->startOfDay();
        $dateExpr = self::dateExpression('created_at');

        /** @var Collection<string, int> $rows */
        $rows = ToolRecord::query()
            ->where('created_at', '>=', $since)
            ->selectRaw("{$dateExpr} as day, count(*) as total")
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $result = [];

        for ($i = 0; $i < $days; $i++) {
            $date = $since->copy()->addDays($i);
            $key = $date->format('Y-m-d');

            $result[] = [
                'day' => $key,
                'label' => $date->format('m-d'),
                'total' => (int) ($rows[$key] ?? 0),
            ];
        }

        return $result;
    }

    /**
     * @return Collection<int, object{tool: string, total: int, failed: int}>
     */
    public static function toolUsageRank(int $limit = 12): Collection
    {
        return ToolRecord::query()
            ->selectRaw("tool, count(*) as total, sum(case when status = 'failed' then 1 else 0 end) as failed")
            ->groupBy('tool')
            ->orderByDesc('total')
            ->limit(max(1, min(30, $limit)))
            ->get();
    }

    protected static function dateExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "date({$column})"
            : "DATE({$column})";
    }
}