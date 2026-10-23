<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 博客园 · 最新文章：https://feed.cnblogs.com/blog/sitehome/rss
 *
 * 该订阅是 Atom 格式，固定返回最新 20 条，字段：
 *  - title            标题（末尾带「 - 作者」，会去掉）
 *  - link[href]       文章地址
 *  - published/updated 发布时间（ISO 8601）
 *  - author.name      作者
 *  - summary          摘要
 */
class CnblogsHotSource extends AbstractHotSource
{
    private const FEED = 'https://feed.cnblogs.com/blog/sitehome/rss';

    /**
     * 需求是最新 20 篇；同时不超过全局 HOT_FETCH_LIMIT。
     */
    private const MAX_ITEMS = 20;

    public function slug(): string
    {
        return 'cnblogs';
    }

    public function fetch(): array
    {
        $url = trim((string) config('hot.cnblogs.api'));

        // .env 里留空时 env('...', default) 会得到空字符串，这里显式回退到默认地址
        if ($url === '') {
            $url = self::FEED;
        }

        $response = $this->request($url, [
            'Accept' => 'application/atom+xml,application/xml,text/xml;q=0.9,*/*;q=0.8',
            'Referer' => 'https://www.cnblogs.com/',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('博客园文章订阅返回 HTTP '.$response->status());
        }

        if (! function_exists('simplexml_load_string')) {
            throw new RuntimeException('服务器缺少 simplexml 扩展，无法解析博客园订阅');
        }

        $feed = @simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);

        if ($feed === false) {
            throw new RuntimeException('博客园文章订阅解析失败：XML 格式不正确');
        }

        // Atom 用 entry；若以后换回 RSS 2.0，则兼容 channel.item
        $entries = isset($feed->entry) ? $feed->entry : ($feed->channel->item ?? null);

        if ($entries === null || count($entries) === 0) {
            throw new RuntimeException('博客园文章订阅为空（订阅地址或结构可能已变更）');
        }

        $items = [];
        $max = min(self::MAX_ITEMS, $this->limit());

        foreach ($entries as $entry) {
            $title = trim((string) ($entry->title ?? ''));
            $author = trim((string) ($entry->author->name ?? ''));

            // 订阅标题末尾会拼上「 - 作者」，去掉后展示更干净
            $suffix = $author !== '' ? ' - '.$author : '';

            if ($suffix !== '' && str_ends_with($title, $suffix)) {
                $title = rtrim(substr($title, 0, -strlen($suffix)));
            }

            if ($title === '') {
                continue;
            }

            $articleUrl = $this->entryUrl($entry);
            $published = (string) ($entry->published ?? $entry->updated ?? '');

            $items[] = $this->item(
                externalId: $this->externalId($articleUrl, $title),
                title: $title,
                url: $articleUrl !== '' ? $articleUrl : null,
                label: $this->isToday($published) ? '新' : null,
                description: $this->summary($entry),
            );

            if (count($items) >= $max) {
                break;
            }
        }

        return $items;
    }

    /**
     * 兼容 Atom（link href）与 RSS 2.0（link 文本）。
     */
    protected function entryUrl(\SimpleXMLElement $entry): string
    {
        $url = '';

        foreach ($entry->link->attributes() as $key => $value) {
            if ((string) $key === 'href') {
                $url = (string) $value;

                break;
            }
        }

        return $url !== '' ? $url : trim((string) $entry->link);
    }

    /**
     * 优先用文章 ID（/p/23410134），其次标题哈希。
     */
    protected function externalId(string $url, string $title): string
    {
        if ($url !== '' && preg_match('~/p/(\d+)~', $url, $matches)) {
            return 'cnblogs-'.$matches[1];
        }

        return 'cnblogs-'.md5($title);
    }

    /**
     * 摘要：订阅里的 summary 是纯文本；为空时从 content 截一小段再剥标签。
     *
     * @return string|null
     */
    protected function summary(\SimpleXMLElement $entry): ?string
    {
        $summary = trim(html_entity_decode(
            strip_tags((string) ($entry->summary ?? '')),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8',
        ));

        if ($summary === '') {
            $content = mb_substr((string) ($entry->content ?? ''), 0, 2000);

            $summary = trim(html_entity_decode(
                strip_tags($content),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8',
            ));
        }

        return $summary !== '' ? $summary : null;
    }

    /**
     * 当天发布的文章标「新」。
     */
    protected function isToday(string $published): bool
    {
        if ($published === '') {
            return false;
        }

        $timestamp = strtotime($published);

        return $timestamp !== false && $timestamp >= now()->startOfDay()->timestamp;
    }
}
