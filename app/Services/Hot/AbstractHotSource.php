<?php

namespace App\Services\Hot;

use App\Services\Hot\Contracts\HotSource;
use App\Support\HotOutboundGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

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
     * 单次请求超时（秒），子类可覆盖。
     */
    protected function timeout(): int
    {
        return max(1, (int) config('hot.timeout', 15));
    }

    /**
     * 请求尝试次数（含首次），子类可覆盖。
     *
     * 默认只打一次：失败交给下一轮定时任务，避免风控/断网时反复请求同一个站点。
     */
    protected function attempts(): int
    {
        return max(1, (int) config('hot.retry', 1));
    }

    /**
     * 响应体上限，避免异常页面把 CLI 内存吃光。
     */
    protected function maxResponseBytes(): int
    {
        return max(512_000, (int) config('hot.max_response_bytes', 8_388_608));
    }

    /**
     * 校验并返回可采集的配置 URL（快手聚合、思否等）。
     */
    protected function resolvedConfigUrl(string $url, string $fallback): string
    {
        $url = trim($url);

        if ($url === '') {
            $url = $fallback;
        }

        return HotOutboundGuard::assert($url);
    }

    protected function httpClient(array $headers = []): PendingRequest
    {
        return Http::withHeaders(array_merge([
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Language' => 'zh-CN,zh;q=0.9',
        ], $headers))
            ->timeout($this->timeout())
            ->retry($this->attempts(), 300, fn (Throwable $error): bool => $error instanceof ConnectionException, throw: false);
    }

    /**
     * 带浏览器请求头发起 GET：不少平台对 UA / Referer 有校验。
     */
    protected function request(string $url, array $headers = []): Response
    {
        $url = HotOutboundGuard::assert($url);
        $response = $this->httpClient($headers)->get($url);
        $this->guardResponseSize($response);

        return $response;
    }

    /**
     * 以 JSON 表单发起 POST（虎嗅等需要 POST 的接口）。
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    protected function postJson(string $url, array $data = [], array $headers = []): Response
    {
        $url = HotOutboundGuard::assert($url);
        $response = $this->httpClient(array_merge($headers, [
            'Content-Type' => 'application/json',
        ]))->post($url, $data);
        $this->guardResponseSize($response);

        return $response;
    }

    protected function guardResponseSize(Response $response): void
    {
        $max = $this->maxResponseBytes();
        $size = strlen($response->body());

        if ($size > $max) {
            throw new RuntimeException('响应体积 '.$size.' 字节超过上限 '.$max.'，已中止解析。');
        }
    }

    /**
     * 从聚合接口返回里取出条目数组（兼容 data / list / result 等常见键）。
     *
     * @param  array<string, mixed>|null  $payload
     * @return list<array<string, mixed>>
     */
    protected function extractList(?array $payload): array
    {
        foreach (['data', 'list', 'result', 'newslist', 'articles'] as $key) {
            $candidate = $payload[$key] ?? null;

            if (is_array($candidate) && array_is_list($candidate)) {
                return $candidate;
            }
        }

        return [];
    }

    /**
     * 兼容常见字段名的标题。
     *
     * @param  array<string, mixed>  $entry
     */
    protected function firstTitle(array $entry): string
    {
        return trim((string) ($entry['title'] ?? $entry['name'] ?? $entry['hotword'] ?? $entry['word'] ?? ''));
    }

    /**
     * 兼容常见字段名的链接。
     *
     * @param  array<string, mixed>  $entry
     */
    protected function firstUrl(array $entry): string
    {
        return (string) ($entry['url'] ?? $entry['link'] ?? '');
    }

    /**
     * 兼容常见字段名的热度值（阅读数 / 热度指数）。
     *
     * @param  array<string, mixed>  $entry
     */
    protected function firstHot(array $entry): ?string
    {
        foreach (['read_num', 'readCount', 'read', 'viewnum', 'view_num'] as $key) {
            $value = $entry[$key] ?? null;

            if (is_numeric($value) && (int) $value > 0) {
                return number_format((int) $value / 10000, 1).' 万阅读';
            }

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        foreach (['hot', 'hot_value', 'index'] as $key) {
            $value = $entry[$key] ?? null;

            if (is_numeric($value) && (int) $value > 0) {
                return $this->hotValueText($value);
            }

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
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
