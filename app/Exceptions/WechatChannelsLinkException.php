<?php

namespace App\Exceptions;

use InvalidArgumentException;

/**
 * 微信视频号（weixin.qq.com/sph/）暂不支持在线解析时的专用提示。
 */
final class WechatChannelsLinkException extends InvalidArgumentException
{
    /**
     * @param  array{title: string, message: string, wechat_qr: string, wechat_id: string}  $contact
     */
    public function __construct(
        string $message,
        private readonly array $contact,
    ) {
        parent::__construct($message);
    }

    /**
     * @return array{title: string, message: string, wechat_qr: string, wechat_id: string}
     */
    public function contact(): array
    {
        return $this->contact;
    }
}