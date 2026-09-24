<?php

namespace App\Services\Hot;

use App\Services\Hot\Contracts\HotSource;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * 采集驱动基类：统一请求头、超时、重试与条目组装，子类只关心「怎么解析」。
 */
abstract class AbstractHotSource implements HotSource
{
    /**
     * 标题最长保留多少字符（防止把整段摘要塞进标题）。
     */
    protected const TITLE_LIMIT = 80;

    public function ready(): bool
    {
        return true;
    }

    public function reason(): ?string
    {
        return null;
    }

    /**
     * 带浏览器请求头发起 GET：不少平台对 UA / Referer 有校验。
     */
    protected function request(string $url, array $headers = []): Response
    {
        return Http::withHeaders(array_merge([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36',
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Language' => 'zh-CN,zh;q=0.9',
        ], $headers))
            ->timeout((int) config('hot.timeout', 15))
            ->retry((int) config('hot.retry', 2), 300, throw: false)
            ->get($url);
    }

    /**
     * 每个平台最多取多少条。
     */
    protected function limit(): int
    {
        return (int) config('hot.limit', 50);
    }

    /**
     * 组装一条标准条目。
     */
    protected function item(
        string $externalId,
        string $title,
        ?string $url = null,
        ?string $hotValue = null,
        ?string $label = null,
        ?string $description = null,
    ): array {
        return [
            'external_id' => $externalId,
            'title' => mb_substr(trim($title), 0, self::TITLE_LIMIT),
            'url' => filled($url) ? $url : null,
            'hot_value' => filled($hotValue) ? $hotValue : null,
            'label' => filled($label) ? $label : null,
            'description' => filled($description) ? mb_substr((string) $description, 0, 100) : null,
        ];
    }

    /**
     * 热度标签：各平台普遍用数字表示（1 新 / 2 热 / 3 沸）。
     */
    protected function labelFromNumber(mixed $value): ?string
    {
        return match ((int) $value) {
            1 => '新',
            2 => '热',
            3 => '沸',
            default => null,
        };
    }

    /**
     * 数字热度转成「xx.x 万」展示文本。
     */
    protected function hotValueText(mixed $value): ?string
    {
        if (! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        return number_format((int) $value / 10000, 1).' 万';
    }
}
