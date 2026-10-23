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
        {--dry-run : 只抓取并报告条数，不写库}
        {--force : 忽略刷新间隔，本轮全部重新抓取}';

    protected $description = '采集各平台热榜并写入数据库';

    public function handle(HotFetcher $fetcher): int
    {
        // CLI 进程默认不限内存，解析异常时可能把整机内存吃光；
        // 给个上限让它自己失败退出，而不是把 MySQL 和 web 进程一起拖垮。
        @ini_set('memory_limit', (string) config('hot.memory_limit', '256M'));

        $slug = $this->argument('platform');
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $report = $fetcher->fetch(filled($slug) ? (string) $slug : null, $dryRun, $force);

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

        // 峰值内存写进日志（schedule 会把输出落到 storage/logs/hot-fetch.log），
        // 排查「定时任务把内存吃满」时直接看这一行就行。
        $this->line('峰值内存：'.round(memory_get_peak_usage(true) / 1048576).'MB');

        return self::SUCCESS;
    }
}
