<?php

namespace Tests\Unit;

use App\Services\ShortVideoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ShortVideoStreamUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_stream_url_uses_short_token_not_raw_cdn_url(): void
    {

        $service = new ShortVideoService;
        $cdn = 'https://v26-luna.douyinvod.com/09f96fd1549442d2baa35ce27/foo/video.mp4';
        $proxy = $service->streamUrl($cdn);

        $this->assertNotNull($proxy);
        $this->assertStringNotContainsString('douyinvod.com', (string) $proxy);
        $this->assertStringContainsString('t=', (string) $proxy);
        $this->assertStringContainsString('e=', (string) $proxy);
        $this->assertStringContainsString('sig=', (string) $proxy);
    }

    public function test_verify_stream_access_accepts_token_route(): void
    {
        $service = new ShortVideoService;
        $cdn = 'https://v26-luna.douyinvod.com/sample/video.mp4';
        $proxy = $service->streamUrl($cdn);
        $this->assertNotNull($proxy);

        parse_str((string) parse_url((string) $proxy, PHP_URL_QUERY), $query);

        $request = Request::create('/api/tools/short-video/stream', 'GET', $query);

        $this->assertTrue($service->verifyStreamAccess($request));
        $this->assertSame($cdn, $service->resolveStreamTarget($request));
    }

    public function test_legacy_url_query_still_verifies(): void
    {
        $service = new ShortVideoService;
        $cdn = 'https://v26-luna.douyinvod.com/legacy/video.mp4';
        $expires = now()->addHour()->timestamp;
        $sig = (new \ReflectionMethod($service, 'streamSignature'))->invoke($service, $cdn, $expires);

        $request = Request::create('/api/tools/short-video/stream', 'GET', [
            'url' => $cdn,
            'e' => $expires,
            'sig' => $sig,
        ]);

        $this->assertTrue($service->verifyStreamAccess($request));
        $this->assertSame($cdn, $service->resolveStreamTarget($request));
    }
}