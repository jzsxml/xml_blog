<?php

namespace App\Support;

use Closure;

/**
 * 前台/后台可展示的 http(s) 外链：拒绝 javascript:、内网特殊写法与用户凭据。
 */
final class SafeHttpUrl
{
    public static function sanitize(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);

        if ($url === '') {
            return null;
        }

        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }

        if (preg_match('#^https?://[^/]*@#i', $url)) {
            return null;
        }

        if (mb_strlen($url) > 500) {
            $url = mb_substr($url, 0, 500);
        }

        return $url;
    }

    /**
     * 校验公网 http(s)（配置类图片外链等）。
     */
    public static function publicHttp(?string $url): ?string
    {
        $clean = self::sanitize($url);

        if ($clean === null) {
            return null;
        }

        return (new PublicUrlGuard([80, 443]))->allows($clean) ? $clean : null;
    }

    /**
     * Laravel 校验闭包：须为安全 http(s) 外链。
     */
    public static function validationRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || self::sanitize($value) === null) {
                $fail('链接须以 http:// 或 https:// 开头，且不能包含账号信息。');
            }
        };
    }
}