<?php

namespace App\Services\Hot\Sources;

use App\Models\HotItem;
use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 微博热搜：匿名请求会被 403，需要在 .env 配置登录后的 Cookie。
 *
 * 返回 JSON：{ data: { realtime: [{ note, num, label_name, is_ad }] } }
 */
class WeiboHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://weibo.com/ajax/side/hotSearch';

    public function slug(): string
    {
        return 'weibo';
    }

    public function ready(): bool
    {
        return filled(config('hot.cookies.weibo'));
    }

    public function reason(): ?string
    {
        return $this->ready() ? null : '未配置 HOT_COOKIE_WEIBO（微博热搜需要登录 Cookie）';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, [
            'Referer' => 'https://weibo.com/',
            'Cookie' => (string) config('hot.cookies.weibo'),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('微博热搜接口返回 HTTP '.$response->status().'（Cookie 可能已过期）');
        }

        $list = $response->json('data.realtime');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('微博热搜接口未返回 realtime 列表（Cookie 可能已过期）');
        }

        $items = [];

        foreach ($list as $entry) {
            // 广告位跳过
            if ((int) ($entry['is_ad'] ?? 0) === 1) {
                continue;
            }

            $title = trim((string) ($entry['note'] ?? $entry['word'] ?? ''));

            if ($title === '') {
                continue;
            }

            // label_name 是中文标签（热 / 新 / 沸 / 商）
            $label = (string) ($entry['label_name'] ?? '');
            $items[] = $this->item(
                externalId: 'weibo-'.md5($title),
                title: $title,
                url: 'https://s.weibo.com/weibo?q='.urlencode('#'.$title.'#'),
                hotValue: $this->hotValueText($entry['num'] ?? null),
                label: array_key_exists($label, HotItem::LABELS) ? $label : null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
