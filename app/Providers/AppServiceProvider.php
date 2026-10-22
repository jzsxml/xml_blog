<?php

namespace App\Providers;

use App\Models\Block;
use App\Models\Category;
use App\Models\HotPlatform;
use App\Models\MusicTrack;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Services\SiteSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * 前台导航数据（单页列表 + 热榜平台）缓存键。
     */
    public const NAV_CACHE_KEY = 'layout:site-nav';

    /**
     * 「有没有可播放曲目」缓存键：首屏只需要这个布尔值。
     */
    public const HAS_MUSIC_CACHE_KEY = 'layout:has-music';

    /**
     * 播放器歌单缓存键：等用户点播放、按需拉取播放器时再用。
     */
    public const MUSIC_CACHE_KEY = 'layout:music-playlist';

    /**
     * 首页统计（文章 / 分类 / 标签数）缓存键。
     */
    public const HOME_STATS_CACHE_KEY = 'home:stats';

    /**
     * 首页展示用的站点统计。
     *
     * 只是三个 count，缓存 10 分钟并由模型事件（ClearsNavCache）在增删改后清掉，
     * 避免首页每次请求都为这几个数字各查一次库。
     *
     * @return array{posts: int, categories: int, tags: int}
     */
    public static function homeStats(): array
    {
        return Cache::remember(
            self::HOME_STATS_CACHE_KEY,
            now()->addMinutes(10),
            fn () => [
                'posts' => (int) Post::query()->published()->count(),
                'categories' => (int) Category::query()->count(),
                'tags' => (int) Tag::query()->count(),
            ],
        );
    }

    /**
     * 是否存在可播放的曲目。
     *
     * 播放器改成按需加载后，首屏不再输出歌单，只靠这个布尔值决定要不要渲染
     * 右下角的音乐盒入口按钮。
     */
    public static function hasMusic(): bool
    {
        return Cache::remember(
            self::HAS_MUSIC_CACHE_KEY,
            now()->addMinutes(10),
            fn () => MusicTrack::query()->published()->exists(),
        );
    }

    /**
     * 播放器歌单（带缓存）：播放器片段被按需拉取时由控制器调用。
     */
    public static function musicPlaylist(): array
    {
        return Cache::remember(
            self::MUSIC_CACHE_KEY,
            now()->addMinutes(10),
            fn () => MusicTrack::playlist(),
        );
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // TCPDF 必须在加载前完成这两个常量设置：
        // 1. K_TCPDF_EXTERNAL_CONFIG —— 跳过 vendor 自带的配置（它会强制把异常模式关掉）；
        // 2. K_TCPDF_THROW_EXCEPTION_ERROR —— 出错时抛异常而不是 die()，便于转换成可读提示。
        if (! defined('K_TCPDF_EXTERNAL_CONFIG')) {
            define('K_TCPDF_EXTERNAL_CONFIG', true);
        }

        if (! defined('K_TCPDF_THROW_EXCEPTION_ERROR')) {
            define('K_TCPDF_THROW_EXCEPTION_ERROR', true);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 开发服务器的标记文件默认写在 public/hot，Web 服务器会把它当静态文件直接返回，
        // 导致同名路由 /hot（热榜）永远进不到 Laravel；这里改用 public/vite.hot，
        // 与 vite.config.js 的 hotFile 配置保持一致。
        Vite::useHotFile(public_path('vite.hot'));

        // 前台导航数据：导航里的单页（后台「单页管理」维护）与热榜平台。
        // 几乎每个前台页面都要用，缓存成一条，省掉每页 1~2 次查询；
        // 相关模型保存 / 删除时会清掉这个缓存（见 Models\Concerns\ClearsNavCache），
        // 10 分钟只是兜底过期时间。
        View::composer('layouts.site', function ($view) {
            $view->with('navData', Cache::remember(
                self::NAV_CACHE_KEY,
                now()->addMinutes(10),
                fn () => [
                    // 导航只需 title / slug，不 select 正文等大字段，避免把 content 拉进内存
                    'pages' => Page::query()->inNav()->get(['title', 'slug'])
                        ->map(fn (Page $page) => ['title' => $page->title, 'slug' => $page->slug])
                        ->all(),
                    // 导航「文章」下拉用的顶级分类；数量含子分类，与分类页展示范围一致
                    'categories' => Category::rootsWithCounts()
                        ->map(fn (array $node) => [
                            'name' => $node['category']->name,
                            'slug' => $node['category']->slug,
                            'posts' => (int) $node['posts_total'],
                        ])
                        ->all(),
                    'hot_platforms' => HotPlatform::query()->enabled()->ordered()->withCount('items')->get(['name', 'slug'])
                        ->map(fn (HotPlatform $platform) => [
                            'name' => $platform->name,
                            'slug' => $platform->slug,
                            'items_count' => $platform->items_count,
                        ])
                        ->all(),
                ],
            ));
        });

        // 网站配置：站点名称、页脚版权/备案、统计代码等，由后台「网站配置」维护
        View::composer(['layouts.site', 'layouts.admin'], function ($view) {
            $view->with('site', [
                'name' => SiteSettings::siteName(),
                'slogan' => SiteSettings::slogan(),
                'logo' => SiteSettings::logoUrl(),
                'favicon' => SiteSettings::faviconUrl(),
                'donation' => SiteSettings::donation(),
                'status' => SiteSettings::status(),
                'status_label' => SiteSettings::statusLabel(),
                // 播放器按需加载：首屏只带一个布尔值（决定要不要渲染入口按钮），
                // 播放器 HTML 与歌单等用户点播放时再取
                'has_music' => self::hasMusic(),
                'keywords' => trim((string) SiteSettings::get('seo_keywords')),
                'robots_index' => SiteSettings::bool('seo_robots_index'),
                'copyright' => SiteSettings::copyright(),
                'footer_slogan' => SiteSettings::footerSlogan(),
                'footer_scripts' => trim((string) SiteSettings::get('footer_scripts')),
                'icp' => trim((string) SiteSettings::get('site_icp')),
                'icp_link' => trim((string) SiteSettings::get('site_icp_link')),
            ]);
        });

        // 区块指令：@block('ad-sidebar')，内容由后台「区块管理」维护
        Blade::directive('block', function (string $expression) {
            return "<?php echo \\App\\Models\\Block::renderSlug({$expression}); ?>";
        });
    }
}
