<?php

namespace App\Services\Hot;

use App\Models\HotItem;
use App\Models\HotPlatform;
use App\Support\HotFetchTelemetry;
use App\Support\HotItemUrl;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 热榜采集调度器：按平台的 slug 找到驱动 → 抓取 → 幂等写库 → 清理旧条目。
 *
 * 设计取舍：
 *  - 按 slug 匹配驱动（config/hot.php），后台加平台时不用改代码；
 *  - 抓取失败只记日志、保留原有榜单，绝不因为一次网络抖动把页面清空；
 *  - 只有解析到条目才替换数据，并按 external_id 幂等更新（重复采集不会产生重复行）。
 */
class HotFetcher
{
    /**
     * 采一个平台或全部平台。
     *
     * @return array<string, array{status: string, count: int, message?: string}>
     */
    public function fetch(?string $slug = null, bool $dryRun = false, bool $force = false): array
    {
        $drivers = collect(config('hot.drivers', []));
        $platforms = HotPlatform::query()
            // 后台停用的平台不再请求，避免无意义的抓取
            ->enabled()
            ->when(filled($slug), fn ($query) => $query->where('slug', $slug))
            // 采集顺序按「上次采集时间」从旧到新（从未采集的排最前），sort_order 只做同刻兜底。
            // 原来固定按 sort_order 抓，一旦时间预算在末尾平台之前耗尽，排在最后的那几个
            // （思否、博客园）就会每轮都被跳过，页面上永远显示「该平台暂无条目」。
            ->orderByRaw('synced_at is null desc')
            ->orderBy('synced_at')
            ->ordered()
            ->get();

        $report = [];

        // 整轮采集的时间预算：到点就不再开始新平台，避免一次卡顿把整轮拖到下一轮定时任务之后
        $deadline = microtime(true) + max(30, (int) config('hot.time_budget', 240));

        foreach ($platforms as $platform) {
            if (microtime(true) >= $deadline) {
                $report[$platform->slug] = [
                    'status' => 'skipped',
                    'count' => 0,
                    'message' => '本轮采集已超出时间预算，留到下一轮',
                ];

                continue;
            }

            // 全量采集时按平台刷新间隔跳过刚采过的平台；
            // 手动指定 slug 时始终采集，方便立即刷新单个榜单。
            if (! $force && $slug === null) {
                $interval = $this->intervalFor($platform->slug);
                $lastSyncedAt = $platform->synced_at;

                if ($lastSyncedAt !== null && $lastSyncedAt->gt(now()->subMinutes($interval))) {
                    $report[$platform->slug] = [
                        'status' => 'skipped',
                        'count' => 0,
                        'message' => '距上次采集不足 '.$interval.' 分钟，跳过',
                    ];

                    continue;
                }
            }

            $driverClass = $drivers->get($platform->slug);

            if (! is_string($driverClass) || ! class_exists($driverClass)) {
                $report[$platform->slug] = [
                    'status' => 'skipped',
                    'count' => 0,
                    'message' => '未配置采集驱动',
                ];

                continue;
            }

            $driver = app($driverClass);

            if (! $driver->ready()) {
                $report[$platform->slug] = [
                    'status' => 'skipped',
                    'count' => 0,
                    'message' => $driver->reason() ?? '驱动未就绪',
                ];

                continue;
            }

            try {
                $items = $driver->fetch();
            } catch (Throwable $error) {
                $report[$platform->slug] = [
                    'status' => 'failed',
                    'count' => 0,
                    'message' => $error->getMessage(),
                ];

                Log::warning('热榜采集失败', [
                    'platform' => $platform->slug,
                    'error' => $error->getMessage(),
                ]);

                continue;
            }

            if ($items === []) {
                $report[$platform->slug] = [
                    'status' => 'empty',
                    'count' => 0,
                    'message' => '未解析到条目，已保留原榜单',
                ];

                continue;
            }

            if ($dryRun) {
                $report[$platform->slug] = [
                    'status' => 'dry-run',
                    'count' => count($items),
                ];

                continue;
            }

            $report[$platform->slug] = [
                'status' => 'ok',
                'count' => $this->store($platform, $items),
            ];
        }

        if (! $dryRun && $report !== []) {
            HotFetchTelemetry::remember($report, $slug === null ? 'scheduled' : 'platform:'.$slug);
        }

        return $report;
    }

    /**
     * 平台刷新间隔（分钟）。
     *
     * 热搜/资讯类保持较高频率，技术文章类降低频率，避免每轮都把全部站点抓一遍。
     */
    protected function intervalFor(string $slug): int
    {
        $default = max(1, (int) config('hot.interval', 20));
        $intervals = (array) config('hot.intervals', []);
        $value = (int) ($intervals[$slug] ?? $default);

        return max(1, $value);
    }

    /**
     * 写入条目：按 external_id 幂等更新排名与热度，并按需删除本轮未出现的旧条目。
     *
     * 原来是一条条 updateOrCreate（每条一次 SELECT + 一次写事务）。50 条榜单就是 100+ 次
     * 数据库往返，每次提交都要刷一次 redo/binlog；在小机器上会形成 fsync 风暴，把整个库拖到
     * 秒级甚至分钟级。这里改成一条 INSERT ... ON DUPLICATE KEY UPDATE 批量写入。
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function store(HotPlatform $platform, array $items): int
    {
        $now = now();
        $rows = [];
        $keep = [];

        foreach ($items as $index => $item) {
            $externalId = $item['external_id'] ?? null;

            // external_id 是唯一键的一部分，为空会让所有条目落到同一条记录上，直接跳过
            if (blank($externalId)) {
                continue;
            }

            $keep[] = (string) $externalId;

            $rows[] = [
                'platform_id' => $platform->id,
                'external_id' => (string) $externalId,
                'rank' => $index + 1,
                'title' => (string) $item['title'],
                'url' => HotItemUrl::sanitize(isset($item['url']) ? (string) $item['url'] : null),
                'hot_value' => $item['hot_value'] ?? null,
                'label' => $item['label'] ?? null,
                'description' => $item['description'] ?? null,
                'fetched_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            HotItem::query()->upsert(
                $rows,
                ['platform_id', 'external_id'],
                ['rank', 'title', 'url', 'hot_value', 'label', 'description', 'fetched_at', 'updated_at'],
            );
        }

        // 解析失败（本轮 0 条）时不动旧数据：宁可在页面上多留一轮旧榜单，
        // 也不要把一次抓取异常变成「整榜被清空」。
        if ($rows !== [] && config('hot.remove_missing', true)) {
            HotItem::query()
                ->where('platform_id', $platform->id)
                ->whereNotIn('external_id', $keep)
                ->delete();
        }

        $platform->forceFill(['synced_at' => $now])->save();

        return count($rows);
    }
}
