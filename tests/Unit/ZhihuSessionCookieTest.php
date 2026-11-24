<?php

namespace Tests\Unit;

use App\Support\ZhihuSessionCookie;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ZhihuSessionCookieTest extends TestCase
{
    #[Test]
    public function normalize_strips_wrapping_quotes_and_newlines(): void
    {
        $cookie = "z_c0=abc\nd_c0=def|123";

        $this->assertSame('z_c0=abc d_c0=def|123', ZhihuSessionCookie::normalize('"'.$cookie.'"'));
    }

    #[Test]
    public function auth_hint_for_expired_ticket(): void
    {
        $hint = ZhihuSessionCookie::authErrorHint([
            'error' => ['name' => 'ERR_TICKET_NOT_EXIST', 'message' => 'x'],
        ]);

        $this->assertStringContainsString('过期', $hint);
    }

    #[Test]
    public function missing_fields_detects_session_keys(): void
    {
        config(['hot.cookies.zhihu' => 'q_c1=only']);

        $this->assertSame(['z_c0', 'd_c0'], ZhihuSessionCookie::missingFields());
        $this->assertNotNull(ZhihuSessionCookie::readinessMessage());
    }
}