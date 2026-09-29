<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 澎湃新闻热榜：https://www.thepaper.cn/
 *
 * 首页右侧栏接口：https://cache.thepaper.cn/contentapi/wwwIndex/rightSidebar
 * 结构：data.hotNews[]，字段：
 *  - contId       文章 ID
 *  - name         标题
 *  - praiseTimes  点赞数（作为热度展示）
 * 详情页：https://www.thepaper.cn/newsDetail_forward_{contId}
 */
class ThePaperHotSource extends AbstractHotSource
{
    private const API = 'https://cache.thepaper.cn/contentapi/wwwIndex/rightSidebar';

    public function slug(): string
    {
        return 'thepaper';
    }

    public function fetch(): array
    {
        $response = $this->request(self::API, [
            'Referer' => 'https://www.thepaper.cn/',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('澎湃新闻热榜接口返回 HTTP '.$response->status());
        }

        $list = $response->json('data.hotNews');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('澎湃新闻热榜结构已变化：data.hotNews 为空');
        }

        $items = [];

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['name'] ?? ''));

            if ($title === '') {
                continue;
            }

            $contId = trim((string) ($entry['contId'] ?? ''));

            $items[] = $this->item(
                externalId: 'thepaper-'.($contId !== '' ? $contId : md5($title)),
                title: $title,
                url: $contId !== ''
                    ? 'https://www.thepaper.cn/newsDetail_forward_'.$contId
                    : 'https://www.thepaper.cn/',
                hotValue: $this->praiseText($entry['praiseTimes'] ?? null),
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 点赞数文案：不足一万时直接展示原数字。
     */
    protected function praiseText(mixed $value): ?string
    {
        if (! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        $praise = (int) $value;

        return $praise >= 10000
            ? $this->hotValueText($praise).'赞'
            : number_format($praise).' 赞';
    }
}
