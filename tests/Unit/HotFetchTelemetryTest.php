<?php

namespace Tests\Unit;

use App\Support\HotFetchTelemetry;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class HotFetchTelemetryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_remember_stores_last_report_summary(): void
    {
        HotFetchTelemetry::remember([
            'douyin' => ['status' => 'ok', 'count' => 50],
            'zhihu' => ['status' => 'failed', 'count' => 0, 'message' => 'timeout'],
        ], 'scheduled');

        $last = HotFetchTelemetry::last();

        $this->assertNotNull($last);
        $this->assertSame(2, $last['total']);
        $this->assertSame(1, $last['ok']);
        $this->assertSame(1, $last['failed']);
        $this->assertSame('douyin', array_key_first($last['platforms']));
    }
}