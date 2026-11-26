<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * 上线前轻量自检：构建产物、调试开关、队列与常见部署陷阱。
 */
class SiteCheckCommand extends Command
{
    protected $signature = 'site:check';

    protected $description = '站点工程自检（构建产物、调试模式、队列、Vite 残留等）';

    public function handle(): int
    {
        $errors = 0;
        $warnings = 0;

        $manifest = public_path('build/manifest.json');
        if (! is_file($manifest)) {
            $this->error('缺少 public/build/manifest.json：请执行 npm run build 并部署 public/build。');
            $errors++;
        } else {
            $this->info('前端构建产物：public/build/manifest.json 存在。');
        }

        foreach (['vite.hot', 'hot'] as $stale) {
            $path = public_path($stale);

            if (is_file($path)) {
                $this->warn("发现 public/{$stale}：生产环境应删除，否则可能劫持路由或引用开发服务器。");
                $warnings++;
            }
        }

        if (config('app.env') === 'production') {
            if (config('app.debug')) {
                $this->error('APP_ENV=production 但 APP_DEBUG=true，请关闭调试模式。');
                $errors++;
            }

            if (config('queue.default') === 'sync') {
                $this->warn('生产环境 QUEUE_CONNECTION=sync：热榜定时采集、B 站/短视频解析入队将无法异步执行。');
                $warnings++;
            }
        } else {
            $this->line('当前非 production 环境（APP_ENV='.config('app.env').'），部分检查仅提示。');
        }

        if (blank(config('app.key'))) {
            $this->error('APP_KEY 为空，请执行 php artisan key:generate。');
            $errors++;
        }

        if (! is_writable(storage_path('logs'))) {
            $this->warn('storage/logs 不可写，日志与 hot-fetch.log 可能无法落盘。');
            $warnings++;
        }

        $this->newLine();
        $this->line("完成：{$errors} 项错误，{$warnings} 项警告。");

        return $errors > 0 ? self::FAILURE : self::SUCCESS;
    }
}