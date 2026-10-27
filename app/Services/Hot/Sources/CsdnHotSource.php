<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * CSDN 热榜：全站综合热榜（72h 热度，时更）。
 *
 * 页面 https://blog.csdn.net/rank/list 的数据来自 Phoenix 接口：
 *   /phoenix/web/blog/hot-rank?page=0&pageSize=50
 * 返回 { code:200, message:"success", data:[...] }，匿名可访问。
 *
 * 注意：接口前面挂着 WAF（521 + JS 挑战页）。实测被拦的条件是「浏览器 UA」——
 * 带 Chrome 的 User-Agent 时 100% 返回 521（挑战页要求执行 JS 才能拿到放行 Cookie），
 * 换成非浏览器 UA（或干脆不带 UA）则稳定 200。所以这里必须覆盖基类的浏览器 UA。
 *
 * 单条字段：
 *  - articleTitle     标题
 *  - articleDetailUrl 文章地址
 *  - hotRankScore     热度分（另有 pcHotRankScore 已是「3.3w」这种展示文案）
 *  - viewCount / favorCount / commentCount 阅读、收藏、评论
 *  - productId        文章 ID（用作 external_id）
 *  - nickName         作者
 */
class CsdnHotSource extends AbstractHotSource
{
    private const ENDPOINT = 'https://blog.csdn.net/phoenix/web/blog/hot-rank';

    /**
     * 接口单页上限：pageSize 传更大也不会多返回，因此请求数按 50 封顶。
     */
    private const MAX_PAGE_SIZE = 50;

    /**
     * 必须是非浏览器 UA：带 Chrome UA 会被 WAF 判定为爬虫并返回 521 挑战页。
     */
    private const USER_AGENT = 'Mozilla/5.0 (compatible; HotRankBot/1.0)';

    public function slug(): string
    {
        return 'csdn';
    }

    public function fetch(): array
    {
        $pageSize = max(1, min(self::MAX_PAGE_SIZE, $this->limit()));

        $response = $this->request(
            self::ENDPOINT.'?page=0&pageSize='.$pageSize.'&type=',
            [
                'User-Agent' => self::USER_AGENT,
                'Referer' => 'https://blog.csdn.net/rank/list',
            ],
        );

        if (! $response->successful()) {
            throw new RuntimeException('CSDN 热榜接口返回 HTTP '.$response->status().($response->status() === 521 ? '（被 WAF 拦截）' : ''));
        }

        $payload = $response->json();

        // 接口用 code 而不是 HTTP 状态表达业务错误
        if ((int) ($payload['code'] ?? 0) !== 200) {
            throw new RuntimeException('CSDN 热榜接口返回异常：'.(string) ($payload['message'] ?? '未知错误'));
        }

        $list = $payload['data'] ?? null;

        if (! is_array($list) || $list === []) {
            throw new RuntimeException('CSDN 热榜接口未返回 data 列表（接口可能已变更）');
        }

        $items = [];

        foreach ($list as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['articleTitle'] ?? ''));

            if ($title === '') {
                continue;
            }

            $url = $this->cleanUrl((string) ($entry['articleDetailUrl'] ?? ''));
            $id = trim((string) ($entry['productId'] ?? ''));

            if ($id === '') {
                $id = md5($title);
            }

            $items[] = $this->item(
                externalId: 'csdn-'.$id,
                title: $title,
                url: $url !== '' ? $url : null,
                hotValue: $this->hotValueText($entry['hotRankScore'] ?? null),
                description: $this->authorText($entry),
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 去掉 spm 之类的追踪参数，只保留文章地址。
     */
    protected function cleanUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '' || ! str_starts_with($url, 'http')) {
            return $url;
        }

        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            return $url;
        }

        return $parts['scheme'].'://'.$parts['host'].($parts['path'] ?? '/');
    }

    /**
     * 列表没有摘要，用「作者」补充说明。
     *
     * @param  array<string, mixed>  $entry
     */
    protected function authorText(array $entry): ?string
    {
        $author = trim((string) ($entry['nickName'] ?? ''));

        return $author !== '' ? $author : null;
    }
}
