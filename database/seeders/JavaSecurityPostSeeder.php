<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPostData;
use Illuminate\Database\Seeder;

/**
 * 写入 Java 安全应急文章（CVE-2026-91403）。
 *
 * 正文数据在 database/seeders/data/java-security-posts.php，按 slug 幂等写入：
 * php artisan db:seed --class=JavaSecurityPostSeeder
 */
class JavaSecurityPostSeeder extends Seeder
{
    use SeedsPostData;

    public function run(): void
    {
        $posts = require __DIR__.'/data/java-security-posts.php';

        $this->seedPostItems($posts);

        $this->command?->info('已写入 '.count($posts).' 篇 Java 安全文章，重复执行会按 slug 覆盖正文。');

        $this->clearPostCaches();
    }
}
