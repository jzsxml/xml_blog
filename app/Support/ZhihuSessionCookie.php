<?php

namespace App\Support;

/**
 * 知乎热榜采集用的登录 Cookie：规范化与就绪检查。
 *
 * 完整 Cookie 须从浏览器 Network 面板复制（含 z_c0、d_c0），勿用 document.cookie。
 */
final class ZhihuSessionCookie
{
    public static function fromConfig(): string
    {
        return self::normalize((string) config('hot.cookies.zhihu', ''));
    }

    public static function normalize(string $raw): string
    {
        $raw = trim($raw);

        if ($raw !== '' && (
            ($raw[0] === '"' && str_ends_with($raw, '"'))
            || ($raw[0] === "'" && str_ends_with($raw, "'"))
        )) {
            $raw = substr($raw, 1, -1);
        }

        $raw = preg_replace('/[\r\n]+/', ' ', $raw) ?? $raw;

        return trim(preg_replace('/\s{2,}/', ' ', $raw) ?? $raw);
    }

    public static function isConfigured(): bool
    {
        return self::fromConfig() !== '';
    }

    /**
     * @return list<string>
     */
    public static function missingFields(): array
    {
        $cookie = self::fromConfig();

        if ($cookie === '') {
            return [];
        }

        $missing = [];

        foreach (['z_c0', 'd_c0'] as $key) {
            if (! preg_match('/\b'.preg_quote($key, '/').'=/', $cookie)) {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    public static function readinessMessage(): ?string
    {
        if (! self::isConfigured()) {
            return '未配置 HOT_COOKIE_ZHIHU（知乎热榜需要登录 Cookie）';
        }

        $missing = self::missingFields();

        if ($missing !== []) {
            return 'HOT_COOKIE_ZHIHU 不完整（缺少 '.implode('、', $missing).'）：请在浏览器开发者工具 → Network 中复制任意 zhihu.com 请求的完整 Cookie 标头，勿用 document.cookie。';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public static function authErrorHint(?array $payload): string
    {
        $error = is_array($payload['error'] ?? null) ? $payload['error'] : [];
        $name = (string) ($error['name'] ?? '');
        $message = (string) ($error['message'] ?? '');
        $combined = $name.' '.$message;

        if (str_contains($combined, 'ERR_TICKET_NOT_EXIST')) {
            return '登录票据已过期，请重新登录知乎并更新 HOT_COOKIE_ZHIHU。';
        }

        if (str_contains($combined, 'ERR_DECODE_SECURE_COOKIE')) {
            return 'z_c0 与 d_c0 不匹配或未成套复制，请从 Network 面板重新复制完整 Cookie。';
        }

        return match ($name) {
            'AuthenticationError' => '身份未验证'.($message !== '' ? '：'.$message : '').'，请确认 Cookie 有效且含 z_c0、d_c0。',
            default => 'Cookie 可能已失效'.($name !== '' ? '（'.$name.')' : '').($message !== '' ? '，'.$message : '').'，请更新 HOT_COOKIE_ZHIHU。',
        };
    }
}