<?php

namespace Tests\Unit;

use App\Support\SafeHttpUrl;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SafeHttpUrlTest extends TestCase
{
    #[Test]
    public function sanitize_blocks_dangerous_schemes(): void
    {
        $this->assertNull(SafeHttpUrl::sanitize('javascript:alert(1)'));
        $this->assertSame('https://example.com/a', SafeHttpUrl::sanitize('https://example.com/a'));
    }
}