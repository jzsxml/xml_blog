<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * 视频分片上传限流：限制同一 IP 的并发上传、创建频率与分片写入频率。
 */
class VideoUploadGuard
{
    /**
     * @return array{allowed: bool, message: string, retry_after: int}
     */
    public function inspectStart(string $ip): array
    {
        $limits = (array) config('video_tools.upload_limits', []);
        $perMinute = max(1, (int) ($limits['starts_per_minute'] ?? 3));
        $perDay = max(1, (int) ($limits['starts_per_day'] ?? 15));
        $activeMax = max(1, (int) ($limits['active_per_ip'] ?? 2));

        $minute = (int) Cache::get($this->minuteStartsKey($ip), 0);

        if ($minute >= $perMinute) {
            return $this->deny('一分钟内新建上传过多，请稍后再试。', 60);
        }

        $day = (int) Cache::get($this->dayStartsKey($ip), 0);

        if ($day >= $perDay) {
            return $this->deny('今日新建上传次数已达上限，请明天再试。', 3600);
        }

        $active = count($this->activeUploads($ip));

        if ($active >= $activeMax) {
            return $this->deny('同时进行的视频上传过多，请先完成或取消后再试。', 120);
        }

        return ['allowed' => true, 'message' => '', 'retry_after' => 0];
    }

    /**
     * @return array{allowed: bool, message: string, retry_after: int}
     */
    public function inspectChunk(string $ip): array
    {
        $limits = (array) config('video_tools.upload_limits', []);
        $perMinute = max(10, (int) ($limits['chunks_per_minute'] ?? 180));

        $minute = (int) Cache::get($this->minuteChunksKey($ip), 0);

        if ($minute >= $perMinute) {
            return $this->deny('分片上传过于频繁，请稍后再试。', 60);
        }

        return ['allowed' => true, 'message' => '', 'retry_after' => 0];
    }

    public function recordStart(string $ip, string $uploadId): void
    {
        $this->bump($this->minuteStartsKey($ip), 60);
        $this->bump($this->dayStartsKey($ip), 86400);
        $this->attachActive($ip, $uploadId);
    }

    public function recordChunk(string $ip): void
    {
        $this->bump($this->minuteChunksKey($ip), 60);
    }

    public function release(string $ip, string $uploadId): void
    {
        $this->detachActive($ip, $uploadId);
    }

    /**
     * @return array{allowed: bool, message: string, retry_after: int}
     */
    protected function deny(string $message, int $retryAfter): array
    {
        return [
            'allowed' => false,
            'message' => $message,
            'retry_after' => max(1, $retryAfter),
        ];
    }

    protected function bump(string $key, int $ttl): void
    {
        $count = (int) Cache::get($key, 0);
        Cache::put($key, $count + 1, $ttl);
    }

    /**
     * @return array<int, string>
     */
    protected function activeUploads(string $ip): array
    {
        $list = Cache::get($this->activeKey($ip), []);

        return is_array($list) ? array_values(array_filter(array_map('strval', $list))) : [];
    }

    protected function attachActive(string $ip, string $uploadId): void
    {
        $list = $this->activeUploads($ip);
        $list[] = $uploadId;
        $ttl = max(300, (int) config('video_tools.temp_ttl', 1800));
        Cache::put($this->activeKey($ip), array_values(array_unique($list)), $ttl);
    }

    protected function detachActive(string $ip, string $uploadId): void
    {
        $list = array_values(array_filter(
            $this->activeUploads($ip),
            static fn (string $id): bool => $id !== $uploadId,
        ));
        $ttl = max(300, (int) config('video_tools.temp_ttl', 1800));
        Cache::put($this->activeKey($ip), $list, $ttl);
    }

    protected function minuteStartsKey(string $ip): string
    {
        return 'video-upload:starts:minute:'.md5($ip);
    }

    protected function dayStartsKey(string $ip): string
    {
        return 'video-upload:starts:day:'.md5($ip).':'.now()->format('Ymd');
    }

    protected function minuteChunksKey(string $ip): string
    {
        return 'video-upload:chunks:minute:'.md5($ip);
    }

    protected function activeKey(string $ip): string
    {
        return 'video-upload:active:'.md5($ip);
    }
}
