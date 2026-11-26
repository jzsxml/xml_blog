<?php

namespace App\Jobs;

use App\Services\Hot\HotFetcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 定时或 CLI 触发的全量 / 单平台热榜采集（无前台轮询状态）。
 */
class RunHotFetchJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 300;

    public function __construct(
        public ?string $slug = null,
        public bool $dryRun = false,
        public bool $force = false,
    ) {}

    public function handle(HotFetcher $fetcher): void
    {
        @ini_set('memory_limit', (string) config('hot.memory_limit', '256M'));

        try {
            $report = $fetcher->fetch($this->slug, $this->dryRun, $this->force);

            Log::info('hot:fetch queue finished', [
                'slug' => $this->slug,
                'platforms' => count($report),
                'peak_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
            ]);
        } catch (Throwable $error) {
            report($error);

            throw $error;
        }
    }
}
