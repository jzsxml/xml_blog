<?php

namespace App\Support;

use App\Models\HotItem;
use App\Models\HotPlatform;
use Illuminate\Support\Collection;

/**
 * 首页侧栏热榜预览：取第一个有条目的启用平台，展示前 3 条。
 */
final class HotHomePreview
{
    /**
     * @return array{platform: HotPlatform, items: Collection<int, HotItem>}|null
     */
    public static function snapshot(): ?array
    {
        $platform = HotPlatform::query()
            ->enabled()
            ->whereHas('items')
            ->ordered()
            ->first();

        if ($platform === null) {
            return null;
        }

        $items = HotItem::query()
            ->where('platform_id', $platform->id)
            ->ranked()
            ->take(3)
            ->get();

        if ($items->isEmpty()) {
            return null;
        }

        return [
            'platform' => $platform,
            'items' => $items,
        ];
    }
}