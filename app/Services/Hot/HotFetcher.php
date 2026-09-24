<?php

namespace App\Services\Hot;

use App\Models\HotItem;
use App\Models\HotPlatform;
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
    public function fetch(?string $slug = null, bool $dryRun = false): array
    {
        $drivers = collect(config('hot.drivers', []));
        $platforms = HotPlatform::query()
            ->when(filled($slug), fn ($query) => $query->where('slug', $slug))
            ->ordered()
            ->get();

        $report = [];

        foreach ($platforms as $platform) {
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

        return $report;
    }

    /**
     * 写入条目：按 external_id 幂等更新排名与热度，并按需删除本轮未出现的旧条目。
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function store(HotPlatform $platform, array $items): int
    {
        $now = now();
        $keep = [];

        foreach ($items as $index => $item) {
            HotItem::query()->updateOrCreate(
                [
                    'platform_id' => $platform->id,
                    'external_id' => $item['external_id'],
                ],
                [
                    'rank' => $index + 1,
                    'title' => $item['title'],
                    'url' => $item['url'] ?? null,
                    'hot_value' => $item['hot_value'] ?? null,
                    'label' => $item['label'] ?? null,
                    'description' => $item['description'] ?? null,
                    'fetched_at' => $now,
                ],
            );

            $keep[] = $item['external_id'];
        }

        if (config('hot.remove_missing', true)) {
            HotItem::query()
                ->where('platform_id', $platform->id)
                ->whereNotIn('external_id', $keep)
                ->delete();
        }

        $platform->forceFill(['synced_at' => $now])->save();

        return count($items);
    }
}
