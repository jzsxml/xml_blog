<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\HotPlatform;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HotController extends Controller
{
    /**
     * 聚合页每个平台预览的条目数。
     */
    public const PREVIEW_ITEMS = 8;

    /**
     * 热榜聚合页：全部平台分区展示，也支持 ?platform=标识 只聚焦单个平台。
     */
    public function index(Request $request): View
    {
        dd('111');
        $platforms = HotPlatform::query()
            ->enabled()
            ->withCount('items')
            ->ordered()
            ->get();

        $slug = trim((string) $request->query('platform', ''));
        $activePlatform = $slug === '' ? null : $platforms->firstWhere('slug', $slug);

        // 聚合模式：每个平台只取前若干条，完整榜单进平台页查看
        $platforms->each(fn (HotPlatform $platform) => $platform->setRelation(
            'items',
            $platform->items()->take(self::PREVIEW_ITEMS)->get(),
        ));

        return view('blog.hot', [
            'platforms' => $platforms,
            'activePlatform' => $activePlatform,
            'totalItems' => (int) $platforms->sum('items_count'),
            'previewItems' => self::PREVIEW_ITEMS,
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
