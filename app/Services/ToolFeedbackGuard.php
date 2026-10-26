<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * 工具反馈的限流。
 *
 * 反馈入口对游客开放，必须同时挡住两种情况：
 * 1. 手抖连点 / 网络重试造成的重复提交（冷却期）；
 * 2. 脚本刷接口（每分钟、每天的上限）。
 *
 * 验证码由 CaptchaService 单独校验，和这里叠加使用。
 */
class ToolFeedbackGuard
{
    /**
     * 检查该 IP 现在能不能提交（只读，不占用次数）。
     *
     * @return array{allowed: bool, message: string, retry_after: int, minute_left: int, day_left: int}
     */
    public function inspect(string $ip): array
    {
        $limits = (array) config('tool_feedback.limits', []);
        $perMinute = max(1, (int) ($limits['per_minute'] ?? 2));
        $perDay = max(1, (int) ($limits['per_day'] ?? 10));

        $wait = (int) Cache::get($this->cooldownKey($ip), 0);

        if ($wait > 0) {
            return $this->deny("提交太频繁了，请 {$wait} 秒后再试。", $wait, $perMinute, $perDay);
        }

        $minute = (int) Cache::get($this->minuteKey($ip), 0);

        if ($minute >= $perMinute) {
            return $this->deny('一分钟内提交次数过多，请稍后再试。', 60, $perMinute, $perDay);
        }

        $day = (int) Cache::get($this->dayKey($ip), 0);

        if ($day >= $perDay) {
            return $this->deny('今天提交的次数已达上限，明天再来吧。', 3600, $perMinute, $perDay);
        }

        return [
            'allowed' => true,
            'message' => '',
            'retry_after' => 0,
            'minute_left' => max(0, $perMinute - $minute),
            'day_left' => max(0, $perDay - $day),
        ];
    }

    /**
     * 提交成功后占用次数。
     */
    public function record(string $ip): void
    {
        $cooldown = max(1, (int) config('tool_feedback.limits.cooldown', 60));

        Cache::put($this->cooldownKey($ip), $cooldown, $cooldown);
        $this->bump($this->minuteKey($ip), 60);
        $this->bump($this->dayKey($ip), 86400);
    }

    /**
     * @return array{allowed: false, message: string, retry_after: int, minute_left: int, day_left: int}
     */
    protected function deny(string $message, int $retryAfter, int $perMinute, int $perDay): array
    {
        return [
            'allowed' => false,
            'message' => $message,
            'retry_after' => max(1, $retryAfter),
            'minute_left' => 0,
            'day_left' => max(0, $perDay),
        ];
    }

    protected function bump(string $key, int $ttl): void
    {
        Cache::put($key, (int) Cache::get($key, 0) + 1, $ttl);
    }

    protected function cooldownKey(string $ip): string
    {
        return 'tool-feedback:cooldown:'.$ip;
    }

    protected function minuteKey(string $ip): string
    {
        return 'tool-feedback:minute:'.$ip.':'.now()->format('YmdHi');
    }

    protected function dayKey(string $ip): string
    {
        return 'tool-feedback:day:'.$ip.':'.now()->format('Ymd');
    }
}
