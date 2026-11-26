<?php

namespace App\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use App\Models\HotItem;
use App\Models\HotPlatform;
use App\Services\Hot\HotFetcher;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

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
            'manualRefreshCooldown' => max(60, (int) config('hot.manual_refresh_cooldown', 120)),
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
            'manualRefreshCooldown' => max(60, (int) config('hot.manual_refresh_cooldown', 120)),
        ]);
    }

    /**
     * 手动刷新单个平台热榜（全站定时采集仍走 hot:fetch，不在此触发）。
     */
    public function refresh(Request $request, HotPlatform $hotPlatform, HotFetcher $fetcher): RedirectResponse|JsonResponse
    {
        abort_unless($hotPlatform->is_enabled, 404);

        $cooldown = max(60, (int) config('hot.manual_refresh_cooldown', 120));
        $throttleKey = 'hot-manual-refresh:'.$hotPlatform->slug.':'.sha1((string) $request->ip());

        if (! Cache::add($throttleKey, 1, $cooldown)) {
            return $this->respondRefresh(
                $request,
                $hotPlatform,
                false,
                "刷新过于频繁，请 {$cooldown} 秒后再试。",
            );
        }

        @ini_set('memory_limit', (string) config('hot.memory_limit', '256M'));
        @set_time_limit(max(45, (int) config('hot.timeout', 15) + 30));

        $report = $fetcher->fetch($hotPlatform->slug);
        $result = $report[$hotPlatform->slug] ?? null;

        if ($result === null) {
            Cache::forget($throttleKey);

            return $this->respondRefresh(
                $request,
                $hotPlatform,
                false,
                '未找到该平台的采集配置，请在后台确认 slug 与 config/hot.php 驱动一致。',
            );
        }

        $message = trim((string) ($result['message'] ?? ''));

        $status = (string) ($result['status'] ?? '');

        if ($status === 'ok') {
            return $this->respondRefresh(
                $request,
                $hotPlatform,
                true,
                "《{$hotPlatform->name}》已更新，共写入 {$result['count']} 条。",
            );
        }

        if ($status === 'empty') {
            return $this->respondRefresh(
                $request,
                $hotPlatform,
                false,
                $message !== '' ? $message : '未解析到新条目，已保留原榜单。',
            );
        }

        if ($status === 'failed' || $status === 'skipped') {
            Cache::forget($throttleKey);
            $fallback = $status === 'skipped'
                ? '暂未采集（驱动未就绪或未配置）'
                : '采集失败，请稍后再试';

            return $this->respondRefresh(
                $request,
                $hotPlatform,
                false,
                $message !== '' ? $message : $fallback,
            );
        }

        return $this->respondRefresh($request, $hotPlatform, false, '更新未完成：'.$status);
    }

    protected function respondRefresh(Request $request, HotPlatform $hotPlatform, bool $ok, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            $hotPlatform->refresh();
            $hotPlatform->loadCount('items');

            return response()->json([
                'ok' => $ok,
                'message' => $message,
                'reload_url' => $this->refreshReloadUrl($request, $hotPlatform),
                'updated_at' => $hotPlatform->lastUpdatedAt()?->format('Y-m-d H:i'),
                'items_count' => (int) $hotPlatform->items_count,
            ]);
        }

        $redirect = $this->refreshRedirect($request, $hotPlatform);

        return $ok
            ? $redirect->with('hot_refresh_success', $message)
            : $redirect->with('hot_refresh_error', $message);
    }

    protected function refreshReloadUrl(Request $request, HotPlatform $hotPlatform): string
    {
        if ($request->input('from') === 'index') {
            return route('hot.index', array_filter([
                'platform' => $request->input('platform_filter'),
            ]));
        }

        return route('hot.show', $hotPlatform);
    }

    protected function refreshRedirect(Request $request, HotPlatform $hotPlatform): RedirectResponse
    {
        if ($request->input('from') === 'index') {
            return redirect()->route('hot.index', array_filter([
                'platform' => $request->input('platform_filter'),
            ]));
        }

        return redirect()->route('hot.show', $hotPlatform);
    }
}
