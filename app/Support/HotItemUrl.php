<?php

namespace App\Support;

/**
 * 热榜条目外链：入库前统一清洗（实现见 SafeHttpUrl）。
 */
final class HotItemUrl
{
    public static function sanitize(?string $url): ?string
    {
        return SafeHttpUrl::sanitize($url);
    }
}