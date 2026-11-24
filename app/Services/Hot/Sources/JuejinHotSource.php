<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 掘金 · 全站最热：站内热榜推荐流接口（POST），无需登录。
 *
 * 返回 JSON：{ err_no: 0, data: [{ item_info: { article_id, title, brief_content, ... } }] }
 * sort_type 默认 3（最热），可通过 config/hot.php 的 juejin 段 / HOT_JUEJIN_SORT_TYPE 调整。
 */
class JuejinHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://api.juejin.cn/recommend_api/v1/article/recommend_all_feed';

    public function slug(): string
    {
        return 'juejin';
    }

    public function fetch(): array
    {
        $url = $this->resolvedConfigUrl((string) config('hot.juejin.api', self::ENDPOINT), self::ENDPOINT);
        $sortType = (int) config('hot.juejin.sort_type', 3);

        $response = $this->postJson($url, [
            'id_type' => 2,
            'client_type' => 2608,
            'sort_type' => $sortType,
            'cursor' => '0',
            'limit' => $this->limit(),
        ], ['Referer' => 'https://juejin.cn/']);

        if (! $response->successful()) {
            throw new RuntimeException('掘金接口返回 HTTP '.$response->status());
        }

        if ($response->json('err_no') !== 0) {
            throw new RuntimeException('掘金接口返回错误：'.(string) $response->json('err_msg'));
        }

        $list = $response->json('data');

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('掘金接口未返回 data 列表（接口可能已变更）');
        }

        $items = [];

        foreach ($list as $entry) {
            $itemInfo = is_array($entry['item_info'] ?? null) ? $entry['item_info'] : $entry;
            $article = is_array($itemInfo['article_info'] ?? null) ? $itemInfo['article_info'] : $itemInfo;

            $title = trim((string) ($article['title'] ?? $itemInfo['title'] ?? $entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $articleId = $article['article_id'] ?? $itemInfo['article_id'] ?? $entry['article_id'] ?? null;

            $items[] = $this->item(
                externalId: 'juejin-'.(is_scalar($articleId) && (string) $articleId !== '' ? (string) $articleId : md5($title)),
                title: $title,
                url: is_scalar($articleId) && (string) $articleId !== '' ? 'https://juejin.cn/post/'.(string) $articleId : null,
                description: $article['brief_content'] ?? $itemInfo['brief_content'] ?? $entry['brief_content'] ?? null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
