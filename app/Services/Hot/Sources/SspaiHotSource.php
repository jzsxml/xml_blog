<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 少数派 · 热门文章：站内「热门文章」标签页接口，无需登录。
 *
 * 返回 JSON：{ error: 0, data: [{ id, title, summary, ... }] }
 */
class SspaiHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://sspai.com/api/v1/article/tag/page/get?limit=50&offset=0&tag=热门文章';

    public function slug(): string
    {
        return 'sspai';
    }

    public function fetch(): array
    {
        $url = $this->resolvedConfigUrl((string) config('hot.sspai.api', self::ENDPOINT), self::ENDPOINT);

        $response = $this->request($url, ['Accept' => 'application/json', 'Referer' => 'https://sspai.com/']);

        if (! $response->successful()) {
            throw new RuntimeException('少数派接口返回 HTTP '.$response->status());
        }

        $list = $response->json('data');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('少数派接口未返回 data 列表（接口可能已变更）');
        }

        $items = [];

        foreach ($list as $entry) {
            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $id = $entry['id'] ?? null;

            $items[] = $this->item(
                externalId: 'sspai-'.(is_scalar($id) && (string) $id !== '' ? (string) $id : md5($title)),
                title: $title,
                url: is_scalar($id) && (string) $id !== '' ? 'https://sspai.com/post/'.(string) $id : null,
                description: $entry['summary'] ?? null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
