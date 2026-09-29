<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * InfoQ 热门：https://www.infoq.cn/
 *
 * 站内公开接口，POST JSON（需要 Referer / Origin，否则被拒）：
 *   https://www.infoq.cn/public/v1/my/recommond   {"size":50,"type":1}
 *
 * 结构：data[]，字段：
 *  - aid            文章 ID
 *  - article_title  标题
 *  - article_summary 摘要
 *  - views          阅读量（榜单按热度排序，用它展示热度）
 *  - uuid           文章地址标识，详情页为 https://www.infoq.cn/article/{uuid}
 */
class InfoQHotSource extends AbstractHotSource
{
    private const API = 'https://www.infoq.cn/public/v1/my/recommond';

    public function slug(): string
    {
        return 'infoq';
    }

    public function fetch(): array
    {
        $response = $this->postJson(self::API, [
            'size' => $this->limit(),
            'type' => 1,
        ], [
            'Referer' => 'https://www.infoq.cn/',
            'Origin' => 'https://www.infoq.cn',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('InfoQ 接口返回 HTTP '.$response->status());
        }

        $list = $response->json('data');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('InfoQ 结构已变化：data 为空');
        }

        $entries = [];

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['article_title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $aid = trim((string) ($entry['aid'] ?? ''));
            $uuid = trim((string) ($entry['uuid'] ?? ''));

            $entries[] = [
                'views' => (int) ($entry['views'] ?? 0),
                'item' => $this->item(
                    externalId: 'infoq-'.($aid !== '' ? $aid : md5($title)),
                    title: $title,
                    url: $uuid !== ''
                        ? 'https://www.infoq.cn/article/'.$uuid
                        : ($aid !== '' ? 'https://www.infoq.cn/article/'.$aid : 'https://www.infoq.cn/'),
                    hotValue: $this->viewsText($entry['views'] ?? null),
                    description: $entry['article_summary'] ?? null,
                ),
            ];

            if (count($entries) >= $this->limit()) {
                break;
            }
        }

        // 接口按时间倒序返回（越新的文章阅读量越低），按阅读量降序才是「热门」的次序
        usort($entries, static fn (array $a, array $b): int => $b['views'] <=> $a['views']);

        return array_column($entries, 'item');
    }

    /**
     * 阅读量文案：不足一万时直接展示原数字，避免出现「0.0 万阅读」。
     */
    protected function viewsText(mixed $value): ?string
    {
        if (! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        $views = (int) $value;

        return $views >= 10000
            ? $this->hotValueText($views).'阅读'
            : number_format($views).' 阅读';
    }
}
