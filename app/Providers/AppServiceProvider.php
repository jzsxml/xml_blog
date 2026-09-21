<?php

namespace App\Providers;

use App\Models\Block;
use App\Models\MusicTrack;
use App\Models\Page;
use App\Services\SiteSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // 前台导航中的单页由后台「单页管理」维护
        View::composer('layouts.site', function ($view) {
            $view->with('navPages', Page::query()->inNav()->get());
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
                'music_tracks' => MusicTrack::playlist(),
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
