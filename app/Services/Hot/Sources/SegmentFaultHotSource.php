<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 思否（SegmentFault）· 最新文章：https://segmentfault.com/blogs/newest
 *
 * 页面由 Next.js 渲染，文章列表在：
 *   __NEXT_DATA__ → props.pageProps.initialState.blogs.articles.rows
 *
 * 单条字段：
 *  - id         文章 ID
 *  - title      标题
 *  - url        文章路径（/a/xxxx）
 *  - created    发布时间（Unix 时间戳）
 *  - real_views 阅读量
 *  - user.name  作者
 *  - blog.name  专栏名
 */
class SegmentFaultHotSource extends AbstractHotSource
{
    private const PAGE = 'https://segmentfault.com/blogs/newest';

    /**
     * 需求是最新 20 篇；同时不超过全局 HOT_FETCH_LIMIT。
     */
    private const MAX_ITEMS = 20;

    public function slug(): string
    {
        return 'segmentfault';
    }

    /**
     * 思否返回的是整页 HTML（数据藏在 __NEXT_DATA__ 里），体积比接口大得多，
     * 跨境线路抖动时 15 秒很容易误判超时，直接表现成「该平台暂无条目」。
     */
    protected function timeout(): int
    {
        return max(30, parent::timeout());
    }

    /**
     * 允许超时后重试一次：失败一次就要再等 20 分钟，空窗太长。
     */
    protected function attempts(): int
    {
        return max(2, parent::attempts());
    }

    public function fetch(): array
    {
        $url = trim((string) config('hot.segmentfault.api'));

        // .env 里留空时 env('...', default) 会得到空字符串，这里显式回退到默认地址
        if ($url === '') {
            $url = self::PAGE;
        }

        $response = $this->request($url, [
            'Accept' => 'text/html,application/xhtml+xml',
            'Referer' => 'https://segmentfault.com/blogs',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('思否文章列表返回 HTTP '.$response->status());
        }

        if (! preg_match('~<script id="__NEXT_DATA__" type="application/json">(.*?)</script>~s', $response->body(), $matches)) {
            throw new RuntimeException('思否文章列表解析失败：页面缺少 __NEXT_DATA__（结构可能已变更）');
        }

        $payload = json_decode($matches[1], true);
        $rows = $payload['props']['pageProps']['initialState']['blogs']['articles']['rows'] ?? null;

        if (! is_array($rows) || $rows === []) {
            throw new RuntimeException('思否文章列表解析失败：articles.rows 为空（结构可能已变更）');
        }

        $items = [];
        $max = min(self::MAX_ITEMS, $this->limit());

        foreach ($rows as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $title = trim((string) ($entry['title'] ?? ''));

            if ($title === '') {
                continue;
            }

            $id = $entry['id'] ?? null;
            $path = trim((string) ($entry['url'] ?? ''));

            $items[] = $this->item(
                externalId: 'segmentfault-'.(is_scalar($id) && (string) $id !== '' ? (string) $id : md5($title)),
                title: $title,
                url: $path === ''
                    ? null
                    : (str_starts_with($path, 'http') ? $path : 'https://segmentfault.com/'.ltrim($path, '/')),
                hotValue: $this->viewsText($entry['real_views'] ?? null),
                description: $this->sourceText($entry),
            );

            if (count($items) >= $max) {
                break;
            }
        }

        return $items;
    }

    /**
     * 列表接口没有摘要，用「作者 · 专栏」补充说明。
     *
     * @param  array<string, mixed>  $entry
     */
    protected function sourceText(array $entry): ?string
    {
        $author = trim((string) ($entry['user']['name'] ?? ''));
        $blog = trim((string) ($entry['blog']['name'] ?? ''));

        return match (true) {
            $author !== '' && $blog !== '' => $author.' · '.$blog,
            $author !== '' => $author,
            $blog !== '' => $blog,
            default => null,
        };
    }

    /**
     * 阅读量文案：不足一万展示原数字，避免出现「0.0 万阅读」。
     */
    protected function viewsText(mixed $value): ?string
    {
        if (! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        $views = (int) $value;

        return $views >= 10000
            ? $this->hotValueText($views).'阅读'
            : number_format($views).' 阅读';
    }
}
