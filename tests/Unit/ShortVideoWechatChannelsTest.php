<?php

namespace Tests\Unit;

use App\Services\ShortVideoService;
use PHPUnit\Framework\TestCase;

class ShortVideoWechatChannelsTest extends TestCase
{
    public function test_detects_weixin_sph_url(): void
    {
        $service = new ShortVideoService;

        $this->assertTrue($service->isWechatChannelsShare('https://weixin.qq.com/sph/ABgJVPnSSu'));
    }

    public function test_does_not_flag_douyin_link(): void
    {
        $service = new ShortVideoService;

        $this->assertFalse($service->isWechatChannelsShare('https://v.douyin.com/abcdef/'));
    }
}