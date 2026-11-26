<?php

namespace App\Support;

class UsesQueue
{
    public static function available(): bool
    {
        return (string) config('queue.default') !== 'sync';
    }
}
