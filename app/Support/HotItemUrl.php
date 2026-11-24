<?php

namespace App\Support;

/**
 * 热榜条目外链：入库前统一清洗，避免 javascript: 等异常协议。
 */
final class HotItemUrl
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
}