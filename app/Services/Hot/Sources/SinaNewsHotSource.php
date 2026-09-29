<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 新浪新闻排行榜：https://top.news.sina.com.cn/
 *
 * 接口按天出榜，返回 JSONP（var data = {...};），需要先剥掉前缀再解析。
 * top_cat=www_www_all_suda_suda 即「总排行」；当日榜单尚未生成时自动回退到前一天。
 * 字段：id、title、media（媒体来源）、url、top_num（热度）
 */
class SinaNewsHotSource extends AbstractHotSource
{
    private const API = 'https://top.news.sina.com.cn/ws/GetTopDataList.php'
        .'?top_type=day&top_cat=www_www_all_suda_suda&top_show_num=50';

    public function slug(): string
    {
        return 'sina';
    }

    public function fetch(): array
    {
        // 当天榜单可能还没生成（尤其凌晨），回退一天再试一次
        $list = $this->fetchByDate(date('Ymd')) ?: $this->fetchByDate(date('Ymd', strtotime('-1 day')));

        if ($list === []) {
            throw new RuntimeException('新浪新闻排行榜暂无数据（当日与前一日均为空，或结构已变化）');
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

            $id = trim((string) ($entry['id'] ?? ''));
            $media = trim((string) ($entry['media'] ?? ''));
            $url = trim((string) ($entry['url'] ?? ''));
            $topNum = $entry['top_num'] ?? null;

            $items[] = $this->item(
                externalId: 'sina-'.($id !== '' ? $id : md5($title)),
                title: $title,
                url: $url !== '' ? $url : 'https://news.sina.com.cn/',
                hotValue: $this->topNumText($topNum),
                description: $media !== '' ? '来源：'.$media : null,
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }

    /**
     * 抓取指定日期的榜单，失败或无数据时返回空数组（由调用方决定是否回退）。
     *
     * @return array<int, array<string, mixed>>
     */
    protected function fetchByDate(string $date): array
    {
        $response = $this->request(self::API.'&top_time='.$date, [
            'Referer' => 'https://top.news.sina.com.cn/',
            'Accept' => 'text/javascript, application/javascript, */*',
        ]);

        if (! $response->successful()) {
            return [];
        }

        // JSONP：var data = { ... };
        if (! preg_match('~var\s+data\s*=\s*(\{.*\})\s*;?\s*$~s', trim($response->body()), $matches)) {
            return [];
        }

        $payload = json_decode($matches[1], true);
        $list = $payload['data'] ?? null;

        return is_array($list) ? $list : [];
    }

    /**
     * 热度：接口给的是带千分位的字符串（如 "1,234,567"）。
     * 新浪的 top_num 量级偏小（几百到几千），不足一万时直接展示原数字。
     */
    protected function topNumText(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $number = (int) str_replace(',', '', (string) $value);

        if ($number <= 0) {
            return null;
        }

        return $number >= 10000 ? $this->hotValueText($number) : number_format($number);
    }
}
