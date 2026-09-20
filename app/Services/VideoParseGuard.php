<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;

/**
 * 视频解析接口的防护：多维度限流 + 人机验证。
 *
 * 限流策略（均在 config/bilibili.php 的 limits 中可调）：
 *  1. 冷却间隔：同一 IP 两次请求至少间隔 cooldown 秒，防止连点；
 *  2. 每分钟请求上限：包含参数错误的请求；
 *  3. 每日请求上限：包含参数错误的请求；
 *  4. 每日解析上限：只统计真正发往 B 站的解析；
 *  5. 免验证额度：前 free_attempts 次解析不需要验证码，超过后必须通过验证码；
 *     验证通过后 verified_ttl 秒内免验证（次数限制依然生效）。
 */
class VideoParseGuard
{
    public function __construct(
        private readonly CaptchaService $captcha,
    ) {
    }

    /**
     * 请求前置检查：消耗冷却 / 每分钟 / 每日请求配额。
     *
     * @return array{allowed: bool, message: ?string, retry_after: ?int, captcha_required: bool, verified: bool, quota: array<string, int>}
     */
    public function inspect(string $ip): array
    {
        $limits = $this->limits();

        // 1. 冷却间隔
        if ($limits['cooldown'] > 0 && RateLimiter::attempts($this->key('cooldown', $ip)) > 0) {
            $wait = max(1, RateLimiter::availableIn($this->key('cooldown', $ip)));

            return $this->deny("请求过于频繁，请 {$wait} 秒后再试。", $wait, $ip);
        }

        RateLimiter::hit($this->key('cooldown', $ip), max(1, $limits['cooldown']));

        // 2. 每分钟请求上限
        $minuteKey = $this->key('minute', $ip);

        if (RateLimiter::attempts($minuteKey) >= $limits['per_minute']) {
            $wait = max(1, RateLimiter::availableIn($minuteKey));

            return $this->deny("每分钟最多请求 {$limits['per_minute']} 次，请 {$wait} 秒后再试。", $wait, $ip);
        }

        RateLimiter::hit($minuteKey, 60);

        // 3. 每日请求上限
        $requestKey = $this->key('requests', $ip);

        if (RateLimiter::attempts($requestKey) >= $limits['per_day_requests']) {
            $wait = max(1, RateLimiter::availableIn($requestKey));

            return $this->deny(
                "今日请求次数已达上限（{$limits['per_day_requests']} 次），请".$this->untilReset($wait).'后重试。',
                $wait,
                $ip,
            );
        }

        RateLimiter::hit($requestKey, 86400);

        // 4. 每日解析上限
        $callKey = $this->key('calls', $ip);
        $used = RateLimiter::attempts($callKey);

        if ($used >= $limits['per_day']) {
            $wait = max(1, RateLimiter::availableIn($callKey));

            return $this->deny(
                "今日解析次数已达上限（{$limits['per_day']} 次），请".$this->untilReset($wait).'后重试。',
                $wait,
                $ip,
            );
        }

        // 5. 免验证额度
        $verified = $this->isVerified($ip);

        return [
            'allowed' => true,
            'message' => null,
            'retry_after' => null,
            'captcha_required' => ! $verified && $used >= $limits['free_attempts'],
            'verified' => $verified,
            'quota' => $this->quota($ip, $used, $verified),
        ];
    }

    /**
     * 只读状态：不消耗任何配额，供前端展示与刷新验证码。
     *
     * @return array<string, mixed>
     */
    public function status(string $ip, bool $withCaptcha = false): array
    {
        $limits = $this->limits();
        $verified = $this->isVerified($ip);
        $used = RateLimiter::attempts($this->key('calls', $ip));
        $captchaRequired = ! $verified && $used >= $limits['free_attempts'];

        $status = [
            'captcha_required' => $captchaRequired,
            'verified' => $verified,
            'quota' => $this->quota($ip, $used, $verified),
            'limits' => [
                'per_minute' => $limits['per_minute'],
                'per_day' => $limits['per_day'],
                'free_attempts' => $limits['free_attempts'],
                'verified_ttl' => $limits['verified_ttl'],
            ],
        ];

        if ($withCaptcha && $captchaRequired) {
            $status['captcha'] = $this->captcha->issue($limits['captcha_ttl'], $limits['captcha_tries']);
        }

        return $status;
    }

    /**
     * 校验验证码，成功后写入免验证窗口。
     *
     * @return array{ok: bool, consumed: bool, message: string}
     */
    public function verifyCaptcha(string $challenge, string $code, string $ip): array
    {
        $result = $this->captcha->verify($challenge, $code);

        if ($result['ok']) {
            $this->markVerified($ip);
        }

        return $result;
    }

    /**
     * 记录一次真实解析。
     */
    public function record(string $ip): void
    {
        RateLimiter::hit($this->key('calls', $ip), 86400);
    }

    /**
     * 标记该 IP 在有效期内免验证码。
     */
    public function markVerified(string $ip): void
    {
        Cache::put($this->key('verified', $ip), true, max(60, $this->limits()['verified_ttl']));
    }

    public function isVerified(string $ip): bool
    {
        return Cache::has($this->key('verified', $ip));
    }

    /**
     * 剩余配额，用于前端展示。
     *
     * @return array<string, int>
     */
    public function quota(string $ip, ?int $used = null, ?bool $verified = null): array
    {
        $limits = $this->limits();
        $used ??= RateLimiter::attempts($this->key('calls', $ip));

        return [
            'day_limit' => $limits['per_day'],
            'day_used' => $used,
            'day_left' => max(0, $limits['per_day'] - $used),
            'free_attempts' => $limits['free_attempts'],
            'free_left' => max(0, $limits['free_attempts'] - $used),
            'minute_limit' => $limits['per_minute'],
            'minute_left' => max(0, $limits['per_minute'] - RateLimiter::attempts($this->key('minute', $ip))),
            'verified' => $verified ?? $this->isVerified($ip),
        ];
    }

    /**
     * @return array{per_minute: int, per_day: int, per_day_requests: int, cooldown: int, free_attempts: int, verified_ttl: int, captcha_ttl: int, captcha_tries: int}
     */
    protected function limits(): array
    {
        $defaults = [
            'per_minute' => 10,
            'per_day' => 100,
            'per_day_requests' => 300,
            'cooldown' => 2,
            'free_attempts' => 5,
            'verified_ttl' => 1800,
            'captcha_ttl' => 300,
            'captcha_tries' => 5,
        ];

        $configured = config('bilibili.limits', []);
        $limits = $defaults;

        foreach ($defaults as $key => $value) {
            $limits[$key] = max(0, (int) ($configured[$key] ?? $value));
        }

        return $limits;
    }

    /**
     * @return array{allowed: false, message: string, retry_after: int, captcha_required: bool, verified: bool, quota: array<string, int>}
     */
    protected function deny(string $message, int $retryAfter, string $ip): array
    {
        return [
            'allowed' => false,
            'message' => $message,
            'retry_after' => $retryAfter,
            'captcha_required' => ! $this->isVerified($ip),
            'verified' => $this->isVerified($ip),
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
        return 'video-parse:'.$name.':'.$ip;
    }
}
