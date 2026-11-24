<?php

namespace App\Support;

/**
 * 资源封面：允许本站上传路径或安全 http(s) 外链。
 */
final class AdminResourceCover
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if ($value === '') {
            return null;
        }

        if (preg_match('#^/images/resources/[a-zA-Z0-9._-]+$#', $value) === 1) {
            return $value;
        }

        return SafeHttpUrl::sanitize($value);
    }
}