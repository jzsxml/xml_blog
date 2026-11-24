<?php

namespace Tests\Unit;

use App\Support\PublicUrlGuard;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PublicUrlGuardTest extends TestCase
{
    public function test_rejects_loopback_ip_literal(): void
    {
        $guard = new PublicUrlGuard([]);

        $this->assertFalse($guard->allows('http://127.0.0.1/'));
    }

    public function test_rejects_private_ipv4_literal(): void
    {
        $guard = new PublicUrlGuard([]);

        $this->assertFalse($guard->allows('http://192.168.0.1/'));
    }

    public function test_assert_includes_resolve_pins_for_domains(): void
    {
        $guard = new PublicUrlGuard([]);

        if (! filter_var(gethostbyname('example.com'), FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE)) {
            $this->markTestSkipped('example.com did not resolve to a public IP in this environment.');
        }

        $result = $guard->assert('https://example.com/');

        $this->assertNotSame([], $result['resolve']);
        $this->assertStringContainsString('example.com', $result['resolve'][0]);
    }

    public function test_assert_throws_on_invalid_scheme(): void
    {
        $guard = new PublicUrlGuard([]);

        $this->expectException(InvalidArgumentException::class);

        $guard->assert('file:///etc/passwd');
    }
}