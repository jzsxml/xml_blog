<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 凤凰热榜：http://s.ifeng.com/
 *
 * 榜单数据内嵌在页面 <script> 的 var allData = {...}; 里（服务端渲染），
 * 取 allData.content.list[]：
 *  - title              标题
 *  - link.weburl        可点击的网页地址（分享页）
 *  - hotLabel.hotGrade  热度文案（如「291万热度」）
 *  - hotLabel.hotTrend  热度等级（1/2/3）
 *  - hotLabel.desp      话题词（如「#部分高校过紧日子#」）
 *  - source             媒体来源
 */
class IfengNewsHotSource extends AbstractHotSource
{
    private const PAGE = 'http://s.ifeng.com/';

    public function slug(): string
    {
        return 'ifeng';
    }

    public function fetch(): array
    {
        $response = $this->request(self::PAGE, [
            'Accept' => 'text/html,application/xhtml+xml',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('凤凰热榜页面返回 HTTP '.$response->status());
        }

        $body = $response->body();
        $marker = 'var allData = ';
        $start = strpos($body, $marker);

        if ($start === false) {
            throw new RuntimeException('凤凰热榜页面结构已变化：未找到 allData 数据块');
        }

        // 注意：allData 某些字符串值里本身就含有 </script>（内嵌的广告脚本），
        // 用正则以 </script> 作结尾会在中间被截断，必须按花括号配对扫描。
        $json = $this->extractJsonObject($body, $start + strlen($marker));

        if ($json === null) {
            throw new RuntimeException('凤凰热榜页面结构已变化：allData 数据块不完整');
        }

        $payload = json_decode($json, true);

        if (! is_array($payload)) {
            throw new RuntimeException('凤凰热榜数据块解析失败');
        }

        $list = $payload['content']['list'] ?? null;

        if (! is_array($list)) {
            throw new RuntimeException('凤凰热榜结构已变化：content.list 不存在');
        }

        $items = [];

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $id = trim((string) ($entry['id'] ?? $entry['documentId'] ?? ''));
            $hotLabel = is_array($entry['hotLabel'] ?? null) ? $entry['hotLabel'] : [];
            $link = is_array($entry['link'] ?? null) ? $entry['link'] : [];
            $source = trim((string) ($entry['source'] ?? ''));
            $desp = trim((string) ($hotLabel['desp'] ?? ''));

            $items[] = $this->item(
                externalId: 'ifeng-'.($id !== '' ? $id : md5($title)),
                title: $title,
                url: (string) ($link['weburl'] ?? $link['url'] ?? self::PAGE),
                hotValue: $this->hotGradeText($hotLabel['hotGrade'] ?? null),
                label: $this->labelFromNumber($hotLabel['hotTrend'] ?? 0),
                description: $desp !== '' ? $desp : ($source !== '' ? '来源：'.$source : null),
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 从页面里按花括号配对取出一个完整的 JSON 对象，字符串内的花括号会被跳过。
     */
    protected function extractJsonObject(string $body, int $offset): ?string
    {
        $length = strlen($body);

        // 跳过赋值符号与空白，定位到对象起始的 {
        while ($offset < $length && $body[$offset] !== '{') {
            $offset++;
        }

        if ($offset >= $length) {
            return null;
        }

        $start = $offset;
        $depth = 0;
        $inString = false;
        $escaped = false;

        for ($i = $offset; $i < $length; $i++) {
            $char = $body[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                } elseif ($char === '\\') {
                    $escaped = true;
                } elseif ($char === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($char === '"') {
                $inString = true;
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                $depth--;

                if ($depth === 0) {
                    return substr($body, $start, $i - $start + 1);
                }
            }
        }

        return null;
    }

    /**
     * 热度文案：接口直接给「291万热度」，去掉后缀只保留数值部分。
     */
    protected function hotGradeText(mixed $value): ?string
    {
        $text = trim((string) $value);

        if ($text === '') {
            return null;
        }

        return str_replace('热度', '', $text);
    }
}
