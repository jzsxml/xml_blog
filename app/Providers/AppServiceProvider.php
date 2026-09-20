<?php

namespace App\Providers;

use App\Models\Block;
use App\Models\Page;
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

        // 区块指令：@block('ad-sidebar')，内容由后台「区块管理」维护
        Blade::directive('block', function (string $expression) {
            return "<?php echo \\App\\Models\\Block::renderSlug({$expression}); ?>";
        });
    }
}
