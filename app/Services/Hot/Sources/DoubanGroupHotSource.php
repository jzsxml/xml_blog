<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 豆瓣小组讨论精选：页面由服务端渲染，逐条从 <div class="channel-item"> 提取。
 *
 * 单条结构：
 *   <div class="likes">277<br>喜欢</div>
 *   <h3><a href="https://www.douban.com/group/topic/501740687/">标题</a></h3>
 *   <div class="block"><p>话题摘要（豆瓣自带省略号截断）</p></div>
 *   <div class="source"><span class="from">来自<a>XX小组</a></span><span class="pubtime">昨天10:54</span></div>
 */
class DoubanGroupHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://www.douban.com/group/explore';

    public function slug(): string
    {
        return 'douban';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, [
            'Accept' => 'text/html,application/xhtml+xml',
            'Referer' => 'https://www.douban.com/',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('豆瓣小组精选页面返回 HTTP '.$response->status());
        }

        // 条目是同级兄弟节点，按起止标记切块后逐个解析。
        $blocks = preg_split('~<div class="channel-item">~', $response->body());

        if (! is_array($blocks) || count($blocks) < 2) {
            throw new RuntimeException('豆瓣小组精选页面结构已变化：未找到 channel-item 列表');
        }

        array_shift($blocks);

        $items = [];

        foreach ($blocks as $block) {
            if (! preg_match('~<h3>\s*<a[^>]+href="([^"]+)"[^>]*>(.*?)</a>~s', $block, $anchor)) {
                continue;
            }

            $title = $this->clean($anchor[2]);

            if ($title === '') {
                continue;
            }

            $url = $this->clean($anchor[1]);

            $likes = preg_match('~class="likes">\s*(\d+)~', $block, $like) ? (int) $like[1] : 0;

            // 摘要：豆瓣的 <p> 通常不闭合，取 block 到 source 之间的文本更稳。
            if (preg_match('~<div class="block">(.*?)<div class="source">~s', $block, $desc)
                || preg_match('~<p[^>]*>(.*?)</div>~s', $block, $desc)) {
                $description = $this->clean($desc[1]);
            } else {
                $description = null;
            }

            $externalId = preg_match('~group/topic/(\d+)~', $url, $id) === 1
                ? 'douban-'.$id[1]
                : 'douban-'.md5($title);

            $items[] = $this->item(
                externalId: $externalId,
                title: $title,
                url: $url,
                hotValue: $likes > 0 ? $likes.' 喜欢' : null,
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
