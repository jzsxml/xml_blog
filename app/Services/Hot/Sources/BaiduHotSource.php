<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 百度热榜：数据内嵌在页面 HTML 的 <!--s-data:{...}--> 注释块里。
 *
 * 结构：data.cards[].content[] => { word, desc, hotScore, appUrl, hotTag }
 *
 * 整段 s-data 偶发无法 json_decode（其它卡片含非标准字段），此时只截取 rankList 的 content 数组。
 */
class BaiduHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://top.baidu.com/board?tab=realtime';

    private const S_DATA_MARKER = '<!--s-data:';

    private const RANK_LIST_NEEDLE = '"component":"rankList","content":';

    public function slug(): string
    {
        return 'baidu';
    }

    public function fetch(): array
    {
        $response = $this->request(self::ENDPOINT, ['Accept' => 'text/html,application/xhtml+xml']);

        if (! $response->successful()) {
            throw new RuntimeException('百度热榜页面返回 HTTP '.$response->status());
        }

        $json = $this->embeddedDataBlock($response->body());
        $entries = $this->rankListEntries($json);

        if ($entries === null) {
            throw new RuntimeException('百度热榜数据块解析失败');
        }

        $items = [];

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['word'] ?? $entry['query'] ?? ''));

            if ($title === '') {
                continue;
            }

            $items[] = $this->item(
                externalId: 'baidu-'.md5($title),
                title: $title,
                url: $entry['appUrl'] ?? $entry['url'] ?? 'https://www.baidu.com/s?wd='.urlencode($title),
                hotValue: $this->hotValueText($entry['hotScore'] ?? null),
                label: $this->labelFromNumber($entry['hotTag'] ?? 0),
                description: $entry['desc'] ?? null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 从热榜页 HTML 中取出 s-data JSON 字符串（不含注释定界符）。
     */
    private function embeddedDataBlock(string $html): string
    {
        $start = strpos($html, self::S_DATA_MARKER);

        if ($start === false) {
            throw new RuntimeException('百度热榜页面结构已变化：未找到 s-data 数据块');
        }

        $jsonStart = $start + strlen(self::S_DATA_MARKER);
        $end = strpos($html, '-->', $jsonStart);

        if ($end === false) {
            throw new RuntimeException('百度热榜页面结构已变化：s-data 数据块未闭合');
        }

        return substr($html, $jsonStart, $end - $jsonStart);
    }

    /**
     * @return list<array<string, mixed>>|null
     */
    private function rankListEntries(string $json): ?array
    {
        $payload = json_decode($json, true);

        if (is_array($payload)) {
            foreach ($payload['data']['cards'] ?? [] as $card) {
                if (($card['component'] ?? '') === 'rankList') {
                    $content = $card['content'] ?? [];

                    return is_array($content) ? $content : null;
                }
            }

            return [];
        }

        $needlePos = strpos($json, self::RANK_LIST_NEEDLE);

        if ($needlePos === false) {
            return null;
        }

        $bracketPos = strpos($json, '[', $needlePos + strlen(self::RANK_LIST_NEEDLE));

        if ($bracketPos === false) {
            return null;
        }

        $slice = $this->sliceJsonBracketed($json, $bracketPos, '[', ']');

        if ($slice === null) {
            return null;
        }

        $content = json_decode($slice, true);

        return is_array($content) ? $content : null;
    }

    /**
     * 从 $start 处的开括号做字符串感知的括号配对，返回完整 JSON 片段（含首尾括号）。
     */
    private function sliceJsonBracketed(string $text, int $start, string $open, string $close): ?string
    {
        if (($text[$start] ?? '') !== $open) {
            return null;
        }

        $depth = 0;
        $inString = false;
        $escape = false;
        $length = strlen($text);

        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];

            if ($inString) {
                if ($escape) {
                    $escape = false;

                    continue;
                }

                if ($char === '\\') {
                    $escape = true;

                    continue;
                }

                if ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;

                continue;
            }

            if ($char === $open) {
                $depth++;
            } elseif ($char === $close) {
                $depth--;

                if ($depth === 0) {
                    return substr($text, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }
}