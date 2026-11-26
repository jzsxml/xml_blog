<?php

namespace App\Jobs;

use App\Models\HotPlatform;
use App\Services\Hot\HotFetcher;
use App\Services\Hot\HotRefreshOutcome;
use App\Support\AsyncTaskStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Throwable;

class FetchHotPlatformJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 180;

    public function __construct(
        public int $platformId,
        public string $taskId,
        public string $throttleKey,
    ) {}

    public function handle(HotFetcher $fetcher): void
    {
        $platform = HotPlatform::query()->find($this->platformId);

        if ($platform === null || ! $platform->is_enabled) {
            Cache::forget($this->throttleKey);
            AsyncTaskStatus::finish($this->taskId, false, '平台不存在或已停用。');

            return;
        }

        @ini_set('memory_limit', (string) config('hot.memory_limit', '256M'));

        try {
            $report = $fetcher->fetch($platform->slug);
            $result = $report[$platform->slug] ?? null;
            $outcome = HotRefreshOutcome::fromFetchResult($result, $platform);

            if ($outcome['forget_throttle']) {
                Cache::forget($this->throttleKey);
            }

            $platform->refresh();
            $platform->loadCount('items');

            AsyncTaskStatus::finish($this->taskId, $outcome['ok'], $outcome['message'], [
                'updated_at' => $platform->lastUpdatedAt()?->format('Y-m-d H:i'),
                'items_count' => (int) $platform->items_count,
            ]);
        } catch (Throwable $error) {
            Cache::forget($this->throttleKey);
            report($error);
            AsyncTaskStatus::finish($this->taskId, false, '采集异常：'.$error->getMessage());
        }
    }
}
