<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Models\User;
use Database\Seeders\AboutPageSeeder;
use Database\Seeders\TechPostSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 首次部署补内容：php artisan blog:seed
 *
 * 线上数据库不进仓库，`migrate --force` 只会建表，所以新服务器默认是「一篇都没有」。
 * 这个命令只在文章表为空时写入 20 篇技术文章（含分类、标签、封面与正文图引用），
 * 已经有内容就跳过，避免把后台改过的文章覆盖回种子数据。
 */
class SeedBlogContent extends Command
{
    protected $signature = 'blog:seed
        {--force : 已有文章时也重新写入（按 slug 覆盖标题、正文与配图）}';

    protected $description = '写入内置的技术文章（仅空库执行，幂等）';

    public function handle(): int
    {
        $total = Post::query()->count();
        $fresh = $total === 0;

        if (! $fresh && ! $this->option('force')) {
            $this->info("数据库里已有 {$total} 篇文章，跳过写入。需要覆盖请加 --force。");

            return self::SUCCESS;
        }

        // 全新环境里连管理员都没有，后台进不去。这里直接建一个并把初始密码打印出来，
        // 否则 TechPostSeeder 只会生成一个随机密码的占位作者，谁都登不上。
        if (! User::query()->exists()) {
            $password = Str::password(16, symbols: false);

            User::create([
                'name' => '站长',
                'email' => 'admin@example.com',
                'password' => Hash::make($password),
            ]);

            $this->warn('已创建管理员账号 admin@example.com');
            $this->line('  初始密码：'.$password);
            $this->warn('  请登录后立刻在后台「个人资料」里修改密码。');
        }

        $exitCode = $this->call('db:seed', [
            '--class' => TechPostSeeder::class,
            '--force' => true,
        ]);

        if ($exitCode !== self::SUCCESS) {
            $this->error('写入失败，可查看日志后重试：php artisan blog:seed');

            return self::FAILURE;
        }

        // 全新站点顺手补上「关于本站」：sitemap 里有 /about，缺页会变成 404。
        // 只在新库执行，避免把后台改过的单页覆盖回默认文案。
        if ($fresh) {
            $this->call('db:seed', ['--class' => AboutPageSeeder::class, '--force' => true]);
        }

        $published = Post::query()->where('status', 'published')->count();

        $this->info("完成：当前可访问的文章共 {$published} 篇。");

        if (! is_dir(public_path('images/posts'))) {
            $this->warn('没有找到 public/images/posts：文章能打开，但封面与正文配图会 404，请把该目录一起发布到服务器。');
        }

        return self::SUCCESS;
    }
}
