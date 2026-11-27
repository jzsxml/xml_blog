<?php

namespace Tests\Unit;

use App\Services\BilibiliVideoService;
use Tests\TestCase;

class BilibiliVideoResolveTest extends TestCase
{
    public function test_resolves_standard_video_url(): void
    {
        $service = new BilibiliVideoService;

        $target = $service->resolveTarget('https://www.bilibili.com/video/BV1souwzsE3J/');

        $this->assertSame('video', $target['type']);
        $this->assertSame('BV1souwzsE3J', $target['bvid']);
        $this->assertSame(1, $target['page']);
    }

    public function test_stream_host_allowlist(): void
    {
        $service = new BilibiliVideoService;

        $this->assertTrue($service->isStreamableUrl('https://upos-sz-estghw.bilivideo.com/upgcxcode/foo.mp4'));
        $this->assertFalse($service->isStreamableUrl('https://example.com/video.mp4'));
    }
}