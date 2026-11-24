<?php

namespace Tests\Unit;

use App\Support\HotItemUrl;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HotItemUrlTest extends TestCase
{
    #[Test]
    public function sanitize_rejects_non_http_schemes(): void
    {
        $this->assertNull(HotItemUrl::sanitize('javascript:alert(1)'));
        $this->assertSame('https://example.com/x', HotItemUrl::sanitize('https://example.com/x'));
    }

    #[Test]
    public function sanitize_rejects_userinfo_in_url(): void
    {
        $this->assertNull(HotItemUrl::sanitize('https://secret@example.com/'));
    }
}