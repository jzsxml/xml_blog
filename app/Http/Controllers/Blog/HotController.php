<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\HotItem;
use App\Models\HotPlatform;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HotController extends Controller
{
    /**
     * 聚合页每个平台默认展示的条目数。
     */
    public const PREVIEW_ITEMS = 8;

    /**
     * 需要多展示一些条目的平台（按 slug 指定），未列出的平台用 PREVIEW_ITEMS。
     */
    public const PREVIEW_ITEMS_BY_SLUG = [
        'toutiao' => 15,
    ];

    /**
     * 取某个平台在聚合页展示的条目数。
     */
    public static function previewItemsFor(HotPlatform $platform): int
    {
        return self::PREVIEW_ITEMS_BY_SLUG[$platform->slug] ?? self::PREVIEW_ITEMS;
    }

    /**
     * 热榜聚合页：全部平台分区展示，也支持 ?platform=标识 只聚焦单个平台。
     */
    public function index(Request $request): View
    {
        $platforms = HotPlatform::query()
            ->enabled()
            ->withCount('items')
            ->ordered()
            ->get();

        $slug = trim((string) $request->query('platform', ''));
        $activePlatform = $slug === '' ? null : $platforms->firstWhere('slug', $slug);

        // 聚合模式：每个平台只预览前若干条。
        // 这里一次取回全部平台的条目、在内存里按平台分组截取，
        // 而不是每个平台各查一次 —— 平台多的时候那就是十几次查询的 N+1。
        $previewItems = HotItem::query()
            ->whereIn('platform_id', $platforms->pluck('id'))
            ->orderBy('platform_id')
            ->ranked()
            ->get()
            ->groupBy('platform_id');

        $platforms->each(fn (HotPlatform $platform) => $platform->setRelation(
            'items',
            $previewItems->get($platform->id, collect())->take(self::previewItemsFor($platform))->values(),
        ));

        return view('blog.hot', [
            'platforms' => $platforms,
            'activePlatform' => $activePlatform,
            'totalItems' => (int) $platforms->sum('items_count'),
        ]);
    }

    /**
     * 单平台完整榜单。
     */
    public function show(HotPlatform $hotPlatform): View
    {
        abort_unless($hotPlatform->is_enabled, 404);

        return view('blog.hot-show', [
            'platform' => $hotPlatform,
            'items' => $hotPlatform->items()->paginate(30),
            'platforms' => HotPlatform::query()->enabled()->withCount('items')->ordered()->get(),
        ]);
    }
}
