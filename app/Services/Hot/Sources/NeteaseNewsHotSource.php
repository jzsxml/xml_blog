<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 网易新闻热点榜：https://m.163.com/fe/api/hot/news/flow
 *
 * 结构：data.list[]
 * 字段：docid、title、source（媒体来源）、ptime
 * 详情页固定为 https://www.163.com/dy/article/{docid}.html
 */
class NeteaseNewsHotSource extends AbstractHotSource
{
    private const API = 'https://m.163.com/fe/api/hot/news/flow';

    public function slug(): string
    {
        return 'netease';
    }

    public function fetch(): array
    {
        $response = $this->request(self::API, [
            'Referer' => 'https://m.163.com/hot',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('网易新闻热榜接口返回 HTTP '.$response->status());
        }

        $list = $this->extractList($response->json('data'));

        if ($list === []) {
            throw new RuntimeException('网易新闻热榜结构已变化：data.list 为空');
        }

        $items = [];

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $docId = trim((string) ($entry['docid'] ?? ''));
            $source = trim((string) ($entry['source'] ?? ''));

            $items[] = $this->item(
                externalId: 'netease-'.($docId !== '' ? $docId : md5($title)),
                title: $title,
                url: $docId !== '' ? 'https://www.163.com/dy/article/'.$docId.'.html' : 'https://m.163.com/hot',
                description: $source !== '' ? '来源：'.$source : null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
