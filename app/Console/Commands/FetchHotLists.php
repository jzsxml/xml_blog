<?php

namespace App\Console\Commands;

use App\Services\Hot\HotFetcher;
use Illuminate\Console\Command;

/**
 * 采集热榜：php artisan hot:fetch [平台slug] [--dry-run]
 */
class FetchHotLists extends Command
{
    protected $signature = 'hot:fetch
        {platform? : 平台 slug（如 baidu、douyin），留空采集全部}
        {--dry-run : 只抓取并报告条数，不写库}';

    protected $description = '采集各平台热榜并写入数据库';

    public function handle(HotFetcher $fetcher): int
    {
        $slug = $this->argument('platform');
        $dryRun = (bool) $this->option('dry-run');
        $report = $fetcher->fetch(filled($slug) ? (string) $slug : null, $dryRun);

        if ($report === []) {
            $this->warn('没有匹配的平台：请先在后台「热榜管理」里添加平台，并确认 slug 与 config/hot.php 的驱动对应。');

            return self::SUCCESS;
        }

        $this->table(
            ['平台', '结果', '条数', '说明'],
            collect($report)->map(fn (array $result, string $platform) => [
                $platform,
                $result['status'],
                $result['count'],
                $result['message'] ?? '',
            ])->values()->all(),
        );

        $total = collect($report)
            ->whereIn('status', $dryRun ? ['dry-run'] : ['ok'])
            ->sum('count');

        $this->info($dryRun
            ? "试运行完成：共解析 {$total} 条（未写库）"
            : "采集完成：共写入 {$total} 条");

        return self::SUCCESS;
    }
}
