<?php

namespace Tests\Unit;

use App\Support\ParseWechatContact;
use Tests\TestCase;

class ParseWechatContactTest extends TestCase
{
    public function test_api_error_includes_contact_and_code(): void
    {
        $body = ParseWechatContact::apiError('解析失败示例');

        $this->assertSame('解析失败示例', $body['message']);
        $this->assertSame(ParseWechatContact::CODE, $body['code']);
        $this->assertArrayHasKey('title', $body['contact']);
        $this->assertArrayHasKey('wechat_qr', $body['contact']);
        $this->assertArrayHasKey('success_title', $body['contact']);
        $this->assertArrayHasKey('success_message', $body['contact']);
        $this->assertArrayHasKey('error_title', $body['contact']);
        $this->assertArrayHasKey('error_message', $body['contact']);
    }
}