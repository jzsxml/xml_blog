<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 抖音热榜：官方榜单接口，无需登录。
 *
 * 返回 JSON：{ active_time, word_list: [{ word, hot_value, label }] }
 */
class DouyinHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://www.iesdouyin.com/web/api/v2/hotsearch/billboard/word/';

    public function slug(): string
    {
        return 'douyin';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, ['Referer' => 'https://www.douyin.com/']);

        if (! $response->successful()) {
            throw new RuntimeException('抖音热榜接口返回 HTTP '.$response->status());
        }

        $words = $response->json('word_list');

        if (! is_array($words) || $words === []) {
            throw new RuntimeException('抖音热榜接口未返回 word_list（接口可能已变更）');
        }

        $items = [];

        foreach ($words as $word) {
            $title = trim((string) ($word['word'] ?? ''));

            if ($title === '') {
                continue;
            }

            $items[] = $this->item(
                externalId: 'douyin-'.md5($title),
                title: $title,
                url: 'https://www.douyin.com/search/'.urlencode($title),
                hotValue: $this->hotValueText($word['hot_value'] ?? null),
                label: $this->labelFromNumber($word['label'] ?? 0),
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
