<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * 热榜采集出站 URL 校验：仅允许公网 http/https（防配置项 SSRF）。
 */
final class HotOutboundGuard
{
    private static ?PublicUrlGuard $guard = null;

    public static function assert(string $url): string
    {
        try {
            return self::guard()->normalize($url);
        } catch (InvalidArgumentException $error) {
            throw new InvalidArgumentException('热榜采集地址不允许：'.$error->getMessage(), 0, $error);
        }
    }

    private static function guard(): PublicUrlGuard
    {
        return self::$guard ??= new PublicUrlGuard([80, 443]);
    }
}