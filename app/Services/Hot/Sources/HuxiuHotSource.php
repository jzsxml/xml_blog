<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 虎嗅网 · 热文：站内文章列表接口（GET）。
 *
 * 返回 JSON：{ success: true, data: { dataList: [{ aid, title, summary, share_url, count_info: { viewnum } }] } }
 */
class HuxiuHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://article-api.huxiu.com/web/article/articleList';

    public function slug(): string
    {
        return 'huxiu';
    }

    public function fetch(): array
    {
        $url = $this->resolvedConfigUrl((string) config('hot.huxiu.api', self::ENDPOINT), self::ENDPOINT);
        $url .= (str_contains($url, '?') ? '&' : '?').'platform=www&pagesize=22&page=1';

        $response = $this->request($url, ['Referer' => 'https://www.huxiu.com/']);

        if (! $response->successful()) {
            throw new RuntimeException('虎嗅接口返回 HTTP '.$response->status());
        }

        $list = $response->json('data.dataList');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('虎嗅接口未返回 dataList（接口可能已变更）');
        }

        $items = [];

        foreach ($list as $entry) {
            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $aid = $entry['aid'] ?? null;
            $url = (string) ($entry['share_url'] ?? '');

            if ($url === '' && is_scalar($aid) && (string) $aid !== '') {
                $url = 'https://www.huxiu.com/article/'.(string) $aid.'.html';
            }

            $viewnum = $entry['count_info']['viewnum'] ?? null;

            $items[] = $this->item(
                externalId: 'huxiu-'.(is_scalar($aid) && (string) $aid !== '' ? (string) $aid : md5($title)),
                title: $title,
                url: $url !== '' ? $url : null,
                hotValue: is_numeric($viewnum) && (int) $viewnum > 0
                    ? number_format((int) $viewnum / 10000, 1).' 万阅读'
                    : null,
                description: $entry['summary'] ?? null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
