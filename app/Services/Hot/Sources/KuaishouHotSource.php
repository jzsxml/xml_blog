<?php

namespace App\Services\Hot\Sources;

use App\Services\Hot\AbstractHotSource;
use RuntimeException;

/**
 * 快手 · 实时热榜：快手官方热榜接口已改为「签名参数 + 行为验证码」，无法直连。
 *
 * 这里接可配置的第三方聚合接口（config/hot.php 的 kuaishou 段 / HOT_KUAISHOU_API），
 * 留空则该平台被跳过并提示未配置。字段做了兼容解析（data / list / result 等）。
 */
class KuaishouHotSource extends AbstractHotSource
{
    public function slug(): string
    {
        return 'kuaishou';
    }

    public function ready(): bool
    {
        return filled(config('hot.kuaishou.api'));
    }

    public function reason(): ?string
    {
        return $this->ready() ? null : '未配置 HOT_KUAISHOU_API（快手官方热榜有签名与验证码，需自备聚合数据源）';
    }

    public function fetch(): array
    {
        $configured = trim((string) config('hot.kuaishou.api'));

        if ($configured === '') {
            throw new RuntimeException('未配置 HOT_KUAISHOU_API');
        }

        $url = $this->resolvedConfigUrl($configured, $configured);
        $response = $this->request($url, ['Accept' => 'application/json']);

        if (! $response->successful()) {
            throw new RuntimeException('快手热榜接口返回 HTTP '.$response->status());
        }

        $list = $this->extractList($response->json());

        if ($list === []) {
            throw new RuntimeException('快手热榜接口未返回列表（接口可能已变更，请检查 HOT_KUAISHOU_API）');
        }

        $items = [];

        foreach ($list as $entry) {
            $title = $this->firstTitle($entry);

            if ($title === '') {
                continue;
            }

            $url = $this->firstUrl($entry);

            $items[] = $this->item(
                externalId: 'kuaishou-'.md5($title),
                title: $title,
                url: $url !== '' ? $url : 'https://www.kuaishou.com/search/video?searchKey='.urlencode($title),
                hotValue: $this->firstHot($entry),
            );

            if (count($items) >= $this->limit()) {
                break;
            }
        }

        return $items;
    }
}
