<?php

namespace App\Models\Concerns;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * 前台布局要用到的数据（单页导航、热榜平台、播放器歌单、首页统计）在 AppServiceProvider 里做了缓存，
 * 这里在这些模型被增删改后清掉对应缓存，避免「后台改完、前台要等缓存过期才生效」。
 *
 * 方法名 boot{TraitName} 是 Eloquent 的约定，use 进模型后会自动调用。
 */
trait ClearsNavCache
{
    public static function bootClearsNavCache(): void
    {
        $forget = static function (): void {
            try {
                Cache::forget(AppServiceProvider::NAV_CACHE_KEY);
                Cache::forget(AppServiceProvider::HAS_MUSIC_CACHE_KEY);
                Cache::forget(AppServiceProvider::MUSIC_CACHE_KEY);
                Cache::forget(AppServiceProvider::HOME_STATS_CACHE_KEY);
                // 内容一变就让 sitemap 重新生成，避免新文章要等半小时才进收录入口
                Cache::forget(\App\Http\Controllers\SitemapController::CACHE_KEY);
                Cache::forget(\App\Http\Controllers\FeedController::CACHE_KEY);
            } catch (Throwable) {
                // 缓存存储暂不可用（例如还没跑迁移）时忽略，下次请求会重新写入
            }
        };

        static::saved($forget);
        static::deleted($forget);
    }
}
