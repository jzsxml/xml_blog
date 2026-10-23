<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 知乎热榜：接口需要登录态，需要在 .env 配置 Cookie。
 *
 * 优先用官方 v3 榜单接口（返回 JSON），若该接口不可用则回退解析 /hot 页面内嵌的数据。
 * 两条路径都做了字段兼容：知乎在不同版本里把标题 / 摘要 / 链接 / 热度放在
 * title_area.text 或 title、excerpt_area.text 或 excerpt、link.url 或 url、metrics_area.text 或 metrics。
 */
class ZhihuHotSource extends AbstractHotSource
{
    private const API = 'https://www.zhihu.com/api/v3/feed/topstory/hot-lists/total?limit=50&desktop=true';

    private const PAGE = 'https://www.zhihu.com/hot';

    public function slug(): string
    {
        return 'zhihu';
    }

    public function ready(): bool
    {
        return filled(config('hot.cookies.zhihu'));
    }

    public function reason(): ?string
    {
        return $this->ready() ? null : '未配置 HOT_COOKIE_ZHIHU（知乎热榜需要登录 Cookie）';
    }

    public function fetch(): array
    {
        $headers = [
            'Referer' => 'https://www.zhihu.com/hot',
            'x-requested-with' => 'XMLHttpRequest',
            'Cookie' => (string) config('hot.cookies.zhihu'),
        ];

        $response = $this->request(self::API, $headers);

        // 401/403 基本就是 Cookie 里的登录票据失效（知乎返回 ERR_TICKET_NOT_EXIST）。
        // 此时页面回退也拿不到 hotList，直接抛出可读原因，避免定时日志只显示「empty」。
        if (in_array($response->status(), [401, 403], true)) {
            $message = (string) ($response->json('error.message') ?? $response->json('error.name') ?? '');

            throw new RuntimeException(
                '知乎 Cookie 已失效（HTTP '.$response->status().($message !== '' ? '，'.$message : '').'），'
                .'请重新登录知乎后更新 HOT_COOKIE_ZHIHU。',
            );
        }

        if ($response->successful()) {
            $items = $this->parseApi($response->json());

            if ($items !== []) {
                return $items;
            }
        }

        // 接口不可用时回退解析页面内嵌数据
        return $this->parsePage();
    }

    /**
     * 解析 v3 榜单接口的返回。
     *
     * @param  array<string, mixed>|null  $payload
     * @return array<int, array<string, mixed>>
     */
    protected function parseApi(?array $payload): array
    {
        $list = $payload['data'] ?? null;

        if (! is_array($list)) {
            return [];
        }

        $items = [];

        foreach ($list as $entry) {
            $target = $entry['target'] ?? null;

            if (! is_array($target)) {
                continue;
            }

            $title = trim((string) ($target['title_area']['text'] ?? $target['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $url = (string) ($target['link']['url'] ?? $target['url'] ?? '');
            // 实测：热度放在条目级的 detail_text（如「1234 万热度」），兼容旧结构里的 metrics 字段
            $hotValue = (string) ($entry['detail_text'] ?? $target['metrics_area']['text'] ?? $target['metrics'] ?? '');
            $description = (string) ($target['excerpt_area']['text'] ?? $target['excerpt'] ?? '');

            $items[] = $this->item(
                externalId: $this->externalId($url, $target, $title),
                title: $title,
                url: $this->normalizeUrl($url, $target, $title),
                hotValue: $hotValue,
                label: $this->labelFromTarget($target, $entry),
                description: $description,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 回退方案：解析 /hot 页面里内嵌的初始数据。
     *
     * @return array<int, array<string, mixed>>
     */
    protected function parsePage(): array
    {
        $response = $this->request(self::PAGE, [
            'Accept' => 'text/html,application/xhtml+xml',
            'Cookie' => (string) config('hot.cookies.zhihu'),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('知乎热榜请求失败：HTTP '.$response->status().'（Cookie 可能已过期）');
        }

        if (! preg_match('~<script id="js-initialData" type="text/json">(.*?)</script>~s', $response->body(), $matches)) {
            throw new RuntimeException('知乎热榜解析失败：接口无数据且页面结构不含初始数据');
        }

        $payload = json_decode($matches[1], true);
        $list = $payload['initialState']['topstory']['hotList'] ?? null;

        if (! is_array($list)) {
            throw new RuntimeException('知乎热榜解析失败：页面初始数据里没有 hotList');
        }

        if ($list === []) {
            throw new RuntimeException('知乎未登录或 Cookie 已失效：页面没有返回热榜数据，请更新 HOT_COOKIE_ZHIHU。');
        }

        $items = [];

        foreach ($list as $entry) {
            $target = $entry['target'] ?? null;

            if (! is_array($target)) {
                continue;
            }

            $title = trim((string) ($target['titleArea']['text'] ?? $target['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $url = (string) ($target['link']['url'] ?? $target['url'] ?? '');
            $items[] = $this->item(
                externalId: $this->externalId($url, $target, $title),
                title: $title,
                url: $this->normalizeUrl($url, $target, $title),
                hotValue: (string) ($entry['detailText'] ?? $entry['detail_text'] ?? $target['metricsArea']['text'] ?? $target['metrics'] ?? ''),
                label: $this->labelFromTarget($target, $entry),
                description: (string) ($target['excerptArea']['text'] ?? $target['excerpt'] ?? ''),
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 条目 ID：优先用题目 ID（target.id），其次链接里的数字，最后标题哈希。
     *
     * @param  array<string, mixed>  $target
     */
    protected function externalId(string $url, array $target, string $title): string
    {
        $id = $target['id'] ?? null;

        if (is_scalar($id) && (string) $id !== '') {
            return 'zhihu-'.(string) $id;
        }

        if (preg_match('~/questions?/(\d+)~', $url, $matches)) {
            return 'zhihu-'.$matches[1];
        }

        return 'zhihu-'.md5($title);
    }

    /**
     * 链接规范化：接口给的是 api.zhihu.com/questions/xxx，改成可点击的网页地址。
     *
     * @param  array<string, mixed>  $target
     */
    protected function normalizeUrl(string $url, array $target, string $title): string
    {
        if (preg_match('~/questions?/(\d+)~', $url, $matches)) {
            return 'https://www.zhihu.com/question/'.$matches[1];
        }

        $id = $target['id'] ?? null;

        if (is_scalar($id) && (string) $id !== '') {
            return 'https://www.zhihu.com/question/'.(string) $id;
        }

        return $url !== '' ? $url : 'https://www.zhihu.com/search?q='.urlencode($title);
    }

    /**
     * 标签：debut（首次上榜）标「新」，label_area / card_label 里的 hot 标「热」。
     *
     * @param  array<string, mixed>  $target
     * @param  array<string, mixed>  $entry
     */
    protected function labelFromTarget(array $target, array $entry = []): ?string
    {
        if (($target['debut'] ?? false) === true || ($entry['debut'] ?? false) === true) {
            return '新';
        }

        $type = (string) ($target['label_area']['type'] ?? $target['labelArea']['type'] ?? $entry['card_label']['type'] ?? '');

        return str_contains($type, 'hot') ? '热' : null;
    }
}
