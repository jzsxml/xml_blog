<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 虎嗅网 · 热文：站内文章列表接口（POST）。
 *
 * 返回 JSON：{ data: { dataList: [{ aid, title, summary, ... }] } }
 */
class HuxiuHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://article-api.huxiu.com/web/article/articleList';

    public function slug(): string
    {
        return 'huxiu';
    }

    public function fetch(): array
    {
        $url = (string) config('hot.huxiu.api', self::ENDPOINT);

        $response = $this->postJson($url, [
            'platform' => 'www',
            'pagesize' => $this->limit(),
            'page' => 1,
        ], ['Referer' => 'https://www.huxiu.com/']);

        if (! $response->successful()) {
            throw new RuntimeException('虎嗅接口返回 HTTP '.$response->status());
        }

        $list = $response->json('data.dataList');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('虎嗅接口未返回 dataList（接口可能已变更）');
        }

        $items = [];

        foreach ($list as $entry) {
            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $aid = $entry['aid'] ?? null;

            $items[] = $this->item(
                externalId: 'huxiu-'.(is_scalar($aid) && (string) $aid !== '' ? (string) $aid : md5($title)),
                title: $title,
                url: is_scalar($aid) && (string) $aid !== '' ? 'https://www.huxiu.com/article/'.(string) $aid.'.html' : null,
                description: $entry['summary'] ?? $entry['summary_plain'] ?? null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
