<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 头条热榜：今日头条官方榜单接口，匿名可访问（实测不带 UA / Referer 也返回 200）。
 *
 * 返回 JSON：{ status, data: [{ ClusterIdStr, Title, Url, HotValue, Label, ... }], fixed_top_data: [...] }
 *
 * 两处需要额外处理：
 *  - 原始 Url 带近 800 字符的 log_pb 追踪参数，而 hot_items.url 只有 500，
 *    这里统一收敛成 /trending/{ClusterIdStr}/ 详情页；
 *  - Label 是英文枚举（new / hot / refuteRumors），需要转成中文标签。
 *
 * 置顶位（fixed_top_data 里的文章）不并入榜单：它不受「热榜排名」影响，
 * 混进来会让排名与热度对不上。
 */
class ToutiaoHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://www.toutiao.com/hot-event/hot-board/?origin=toutiao_pc';

    public function slug(): string
    {
        return 'toutiao';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, ['Referer' => 'https://www.toutiao.com/']);

        if (! $response->successful()) {
            throw new RuntimeException('头条热榜接口返回 HTTP '.$response->status());
        }

        $payload = $response->json();
        $list = is_array($payload) ? ($payload['data'] ?? null) : null;

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('头条热榜接口未返回 data 列表（接口可能已变更）');
        }

        $items = [];

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['Title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $clusterId = trim((string) ($entry['ClusterIdStr'] ?? $entry['ClusterId'] ?? ''));

            // 没有 cluster id 时用标题兜底，至少保证 external_id 稳定
            if ($clusterId === '') {
                $clusterId = md5($title);
            }

            $items[] = $this->item(
                externalId: 'toutiao-'.$clusterId,
                title: $title,
                url: 'https://www.toutiao.com/trending/'.$clusterId.'/',
                hotValue: $this->hotValueText($entry['HotValue'] ?? null),
                label: $this->labelText($entry['Label'] ?? ''),
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 英文标签枚举转中文。
     */
    private function labelText(mixed $value): ?string
    {
        return match (strtolower(trim((string) $value))) {
            'new' => '新',
            'hot' => '热',
            'boom', 'explosive' => '爆',
            'refuterumors' => '辟谣',
            default => null,
        };
    }
}
