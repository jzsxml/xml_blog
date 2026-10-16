<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

/**
 * 天气查询的按 IP 限流（与视频解析的 VideoParseGuard 同一套写法，只是不需要人机验证）。
 *
 * 三个维度（config/qweather.php 的 limits 可调）：
 *  1. 冷却间隔：同一 IP 两次查询至少间隔 cooldown 秒，挡连点；
 *  2. 每分钟上限：无论是否命中缓存都计数，挡高频刷接口；
 *  3. 每日上限：只在真正请求和风天气时计数（命中缓存的重复查询不算），
 *     保护的是上游配额，所以「来回看同一个城市」不会被扣。
 *
 * 计数走 RateLimiter（缓存驱动），key 里带 IP，互不影响。
 */
class WeatherGuard
{
    /**
     * 查询前置检查，通过则消耗冷却与每分钟配额。
     *
     * @return array{allowed: bool, message: ?string, retry_after: ?int, quota: array<string, int>}
     */
    public function inspect(string $ip): array
    {
        $limits = $this->limits();

        // 1. 冷却间隔：上一次的窗口还没过，说明点太快了
        if ($limits['cooldown'] > 0 && RateLimiter::attempts($this->key('cooldown', $ip)) > 0) {
            $wait = max(1, RateLimiter::availableIn($this->key('cooldown', $ip)));

            return $this->deny("查询太频繁了，请 {$wait} 秒后再试。", $wait, $ip);
        }

        RateLimiter::hit($this->key('cooldown', $ip), max(1, $limits['cooldown']));

        // 2. 每分钟上限
        $minuteKey = $this->key('minute', $ip);

        if ($limits['per_minute'] > 0 && RateLimiter::attempts($minuteKey) >= $limits['per_minute']) {
            $wait = max(1, RateLimiter::availableIn($minuteKey));

            return $this->deny("每分钟最多查询 {$limits['per_minute']} 次，请 {$wait} 秒后再试。", $wait, $ip);
        }

        RateLimiter::hit($minuteKey, 60);

        // 3. 每日上游配额
        if ($this->dailyLeft($ip) <= 0) {
            $wait = max(1, RateLimiter::availableIn($this->key('daily', $ip)));

            return $this->deny(
                "今日查询次数已达上限（{$limits['per_day']} 次），请".$this->untilReset($wait).'后重试。',
                $wait,
                $ip,
            );
        }

        return [
            'allowed' => true,
            'message' => null,
            'retry_after' => null,
            'quota' => $this->quota($ip),
        ];
    }

    /**
     * 记录一次真正发往和风天气的查询（命中缓存时不要调用）。
     */
    public function record(string $ip): void
    {
        RateLimiter::hit($this->key('daily', $ip), 86400);
    }

    /**
     * 剩余配额，供前台展示。
     *
     * @return array{day_limit: int, day_used: int, day_left: int, minute_limit: int, minute_left: int}
     */
    public function quota(string $ip): array
    {
        $limits = $this->limits();
        $used = RateLimiter::attempts($this->key('daily', $ip));

        return [
            'day_limit' => $limits['per_day'],
            'day_used' => $used,
            'day_left' => max(0, $limits['per_day'] - $used),
            'minute_limit' => $limits['per_minute'],
            'minute_left' => max(0, $limits['per_minute'] - RateLimiter::attempts($this->key('minute', $ip))),
        ];
    }

    /**
     * @return array{cooldown: int, per_minute: int, per_day: int}
     */
    public function limits(): array
    {
        $defaults = ['cooldown' => 1, 'per_minute' => 12, 'per_day' => 20];
        $configured = (array) config('qweather.limits', []);
        $limits = [];

        foreach ($defaults as $name => $value) {
            $limits[$name] = max(0, (int) ($configured[$name] ?? $value));
        }

        return $limits;
    }

    protected function dailyLeft(string $ip): int
    {
        return max(0, $this->limits()['per_day'] - RateLimiter::attempts($this->key('daily', $ip)));
    }

    /**
     * @return array{allowed: false, message: string, retry_after: int, quota: array<string, int>}
     */
    protected function deny(string $message, int $retryAfter, string $ip): array
    {
        return [
            'allowed' => false,
            'message' => $message,
            'retry_after' => $retryAfter,
            'quota' => $this->quota($ip),
        ];
    }

    /**
     * 把秒数转成「X 分钟 / X 小时」提示。
     */
    protected function untilReset(int $seconds): string
    {
        if ($seconds >= 3600) {
            return round($seconds / 3600, 1).' 小时';
        }

        if ($seconds >= 60) {
            return ceil($seconds / 60).' 分钟';
        }

        return $seconds.' 秒';
    }

    protected function key(string $name, string $ip): string
    {
        return 'weather:'.$name.':'.$ip;
    }
}
