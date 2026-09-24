<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * B 站热榜：接口有风控，需要在 .env 配置 Cookie（含 buvid3 等）。
 *
 * 返回 JSON：{ data: { list: [{ bvid, title, tname, stat: { view } }] } }
 */
class BilibiliHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://api.bilibili.com/x/web-interface/ranking/v2';

    public function slug(): string
    {
        return 'bilibili';
    }

    public function ready(): bool
    {
        return filled(config('hot.cookies.bilibili'));
    }

    public function reason(): ?string
    {
        return $this->ready() ? null : '未配置 HOT_COOKIE_BILIBILI（B 站热榜有风控，需要登录 Cookie）';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, [
            'Referer' => 'https://www.bilibili.com/v/popular/rank/all',
            'Origin' => 'https://www.bilibili.com',
            'Cookie' => (string) config('hot.cookies.bilibili'),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('B 站热榜接口返回 HTTP '.$response->status());
        }

        $code = $response->json('code');

        if ($code !== 0) {
            throw new RuntimeException('B 站热榜接口返回错误码 '.$code.'（Cookie 可能已过期或缺少 buvid3）');
        }

        $list = $response->json('data.list');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('B 站热榜接口未返回列表');
        }

        $items = [];

        foreach ($list as $entry) {
            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $bvid = (string) ($entry['bvid'] ?? '');
            $views = $entry['stat']['view'] ?? null;

            $items[] = $this->item(
                externalId: $bvid !== '' ? 'bilibili-'.$bvid : 'bilibili-'.md5($title),
                title: $title,
                url: filled($entry['short_link_v2'] ?? null)
                    ? (string) $entry['short_link_v2']
                    : ($bvid !== '' ? 'https://www.bilibili.com/video/'.$bvid : null),
                hotValue: is_numeric($views) ? number_format((int) $views / 10000, 1).' 万播放' : null,
                label: null,
                description: filled($entry['tname'] ?? null) ? (string) $entry['tname'] : null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
