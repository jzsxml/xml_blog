<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPostData;
use Illuminate\Database\Seeder;

/**
 * 写入 Laravel Artisan 命令速查文章。
 *
 * 正文数据在 database/seeders/data/laravel-command-posts.php，按 slug 幂等写入：
 * php artisan db:seed --class=LaravelCommandPostSeeder
 */
class LaravelCommandPostSeeder extends Seeder
{
    use SeedsPostData;

    public function run(): void
    {
        $posts = require __DIR__.'/data/laravel-command-posts.php';

        $this->seedPostItems($posts);

        $this->command?->info('已写入 '.count($posts).' 篇 Laravel 命令速查文章，重复执行会按 slug 覆盖正文。');

        $this->clearPostCaches();
    }
}
