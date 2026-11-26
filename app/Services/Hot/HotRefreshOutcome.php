<?php

namespace App\Services\Hot;

use App\Models\HotPlatform;

class HotRefreshOutcome
{
    /**
     * @param  array{status?: string, count?: int, message?: string}|null  $result
     * @return array{ok: bool, message: string, forget_throttle: bool}
     */
    public static function fromFetchResult(?array $result, HotPlatform $platform): array
    {
        if ($result === null) {
            return [
                'ok' => false,
                'message' => '未找到该平台的采集配置，请在后台确认 slug 与 config/hot.php 驱动一致。',
                'forget_throttle' => true,
            ];
        }

        $message = trim((string) ($result['message'] ?? ''));
        $status = (string) ($result['status'] ?? '');

        if ($status === 'ok') {
            return [
                'ok' => true,
                'message' => "《{$platform->name}》已更新，共写入 ".(int) ($result['count'] ?? 0).' 条。',
                'forget_throttle' => false,
            ];
        }

        if ($status === 'empty') {
            return [
                'ok' => false,
                'message' => $message !== '' ? $message : '未解析到新条目，已保留原榜单。',
                'forget_throttle' => false,
            ];
        }

        if ($status === 'failed' || $status === 'skipped') {
            $fallback = $status === 'skipped'
                ? '暂未采集（驱动未就绪或未配置）'
                : '采集失败，请稍后再试';

            return [
                'ok' => false,
                'message' => $message !== '' ? $message : $fallback,
                'forget_throttle' => true,
            ];
        }

        return [
            'ok' => false,
            'message' => '更新未完成：'.$status,
            'forget_throttle' => true,
        ];
    }
}
