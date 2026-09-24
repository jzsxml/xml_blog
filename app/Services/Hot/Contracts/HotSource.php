<?php

namespace App\Services\Hot\Contracts;

/**
 * 热榜采集驱动：一个平台一个实现。
 */
interface HotSource
{
    /**
     * 平台标识，与 HotPlatform.slug 对应。
     */
    public function slug(): string;

    /**
     * 是否具备运行条件（例如需要登录 Cookie 的平台是否已配置）。
     */
    public function ready(): bool;

    /**
     * 不具备条件时的说明（写入采集报告与日志）。
     */
    public function reason(): ?string;

    /**
     * 抓取榜单，返回按排名顺序排列的标准化条目。
     *
     * 每条包含：external_id、title、url、hot_value、label、description
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetch(): array;
}
