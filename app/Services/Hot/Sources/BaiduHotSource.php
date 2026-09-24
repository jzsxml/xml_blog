<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 百度热榜：数据内嵌在页面 HTML 的 <!--s-data:{...}--> 注释块里。
 *
 * 结构：data.cards[].content[] => { word, desc, hotScore, appUrl, hotTag }
 */
class BaiduHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://top.baidu.com/board?tab=realtime';

    public function slug(): string
    {
        return 'baidu';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, ['Accept' => 'text/html,application/xhtml+xml']);

        if (! $response->successful()) {
            throw new RuntimeException('百度热榜页面返回 HTTP '.$response->status());
        }

        if (! preg_match('~<!--s-data:(.*?)-->~s', $response->body(), $matches)) {
            throw new RuntimeException('百度热榜页面结构已变化：未找到 s-data 数据块');
        }

        $payload = json_decode($matches[1], true);

        if (! is_array($payload)) {
            throw new RuntimeException('百度热榜数据块解析失败');
        }

        $items = [];

        foreach ($payload['data']['cards'] ?? [] as $card) {
            foreach ($card['content'] ?? [] as $entry) {
                $title = trim((string) ($entry['word'] ?? $entry['query'] ?? ''));

                if ($title === '') {
                    continue;
                }

                $items[] = $this->item(
                    externalId: 'baidu-'.md5($title),
                    title: $title,
                    url: $entry['appUrl'] ?? $entry['url'] ?? 'https://www.baidu.com/s?wd='.urlencode($title),
                    hotValue: $this->hotValueText($entry['hotScore'] ?? null),
                    label: $this->labelFromNumber($entry['hotTag'] ?? 0),
                    description: $entry['desc'] ?? null,
                );

                if (count($items) >= $this->limit()) {
                    break 2;
                }
            }
        }

        return $items;
    }
}
