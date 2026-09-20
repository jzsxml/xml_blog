<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * 请求的清晰度未被 B 站接受（通常是需要大会员或登录），
 * 用于触发「自动降级重试」，避免直接失败。
 */
class QualityNotAvailableException extends RuntimeException
{
}
