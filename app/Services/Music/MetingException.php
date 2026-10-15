<?php

namespace App\Services\Music;

use RuntimeException;

/**
 * 音乐边车服务的可预期错误。
 *
 * 带上 HTTP 状态码，让控制器可以直接映射成对外响应：
 * 4xx 表示这次请求本身取不到（例如该曲目需要付费、平台没返回地址），
 * 5xx 表示服务侧有问题（边车没启动、上游超时、令牌不对）。
 */
class MetingException extends RuntimeException
{
    public function __construct(string $message, protected int $status = 502)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }
}
