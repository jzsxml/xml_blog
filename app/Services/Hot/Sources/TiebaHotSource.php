<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 贴吧热议榜：榜单由服务端直接渲染在 HTML 里，逐条从 <li class="topic-top-item"> 提取。
 *
 * 单条结构：
 *   <a class="topic-text" href=".../hottopic?topic_id=28366789&topic_name=...">标题</a>
 *   <span class="topic-num">175.3W实时讨论</span>
 *   <p class="topic-top-item-desc">话题简介</p>
 */
class TiebaHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://tieba.baidu.com/hottopic/browse/topicList?res_type=1';

    public function slug(): string
    {
        return 'tieba';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, [
            'Accept' => 'text/html,application/xhtml+xml',
            'Referer' => 'https://tieba.baidu.com/',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('贴吧热议榜页面返回 HTTP '.$response->status());
        }

        if (! preg_match_all('~<li class="topic-top-item">(.*?)</li>~s', $response->body(), $blocks)) {
            throw new RuntimeException('贴吧热议榜页面结构已变化：未找到 topic-top-item 列表');
        }

        $items = [];

        foreach ($blocks[1] as $block) {
            if (! preg_match('~<a\b[^>]*class="topic-text"[^>]*>(.*?)</a>~s', $block, $anchor)) {
                continue;
            }

            $title = $this->clean($anchor[1]);

            if ($title === '') {
                continue;
            }

            $url = preg_match('~href="([^"]+)"~', $anchor[0], $href)
                ? $this->clean($href[1])
                : null;

            $hotValue = preg_match('~class="topic-num">(.*?)</span>~s', $block, $num)
                ? $this->clean($num[1])
                : null;

            $description = preg_match('~class="topic-top-item-desc">(.*?)</p>~s', $block, $desc)
                ? $this->clean($desc[1])
                : null;

            $externalId = ($url !== null && preg_match('~topic_id=(\d+)~', $url, $id) === 1)
                ? 'tieba-'.$id[1]
                : 'tieba-'.md5($title);

            $items[] = $this->item(
                externalId: $externalId,
                title: $title,
                url: $url,
                hotValue: $hotValue,
                description: $description,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 去除标签、还原 HTML 实体并压缩空白。
     */
    private function clean(string $value): string
    {
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('~\s+~u', ' ', $text) ?? '');
    }
}
