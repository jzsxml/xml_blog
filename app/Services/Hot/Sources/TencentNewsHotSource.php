<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 腾讯新闻热点榜：https://r.inews.qq.com/gw/event/hot_ranking_list
 *
 * 结构：idlist[0].newslist[]
 * 首个条目是榜单头部的占位项（没有 title），按 title 为空过滤掉。
 * 字段：id、title、abstract、source、hotEvent.hotScore
 */
class TencentNewsHotSource extends AbstractHotSource
{
    private const API = 'https://r.inews.qq.com/gw/event/hot_ranking_list?page_size=50';

    public function slug(): string
    {
        return 'tencent';
    }

    public function fetch(): array
    {
        $response = $this->request(self::API, [
            'Referer' => 'https://news.qq.com/',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('腾讯新闻热榜接口返回 HTTP '.$response->status());
        }

        $list = $response->json('idlist.0.newslist');

        if (! is_array($list)) {
            throw new RuntimeException('腾讯新闻热榜结构已变化：idlist[0].newslist 不存在');
        }

        $items = [];

        foreach ($list as $index => $entry) {
            if (! is_array($entry)) {
                continue;
            }

            // 首条固定是榜单说明（「腾讯新闻用户最关注的热点，每10分钟更新一次」），跳过
            if ($index === 0) {
                continue;
            }

            $title = trim((string) ($entry['title'] ?? ''));

            // 兜底挡掉其它异常条目
            if ($title === '') {
                continue;
            }

            $id = trim((string) ($entry['id'] ?? ''));

            $items[] = $this->item(
                externalId: 'tencent-'.($id !== '' ? $id : md5($title)),
                title: $title,
                url: $id !== '' ? 'https://new.qq.com/rain/a/'.$id : 'https://news.qq.com/',
                hotValue: $this->hotValueText($entry['hotEvent']['hotScore'] ?? null),
                description: $entry['abstract'] ?? null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
