<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * 写入安全应急类文章（PHP2SHELL 等）。
 *
 * 正文数据在 database/seeders/data/security-posts.php，按 slug 幂等写入：
 * php artisan db:seed --class=SecurityPostSeeder
 *
 * 与 TechPostSeeder 的区别：这里不覆盖发布时间与浏览量。
 * 线上补文章时重复执行不会把「发布几天、已有阅读量」的文章改回今天发布。
 */
class SecurityPostSeeder extends Seeder
{
    public function run(): void
    {
        $author = $this->author();
        $posts = require __DIR__.'/data/security-posts.php';

        foreach ($posts as $item) {
            $post = Post::firstOrNew(['slug' => $item['slug']]);
            $isNew = ! $post->exists;

            $post->fill([
                'user_id' => $author->id,
                'category_id' => Category::query()->where('slug', $item['category'])->value('id'),
                'title' => $item['title'],
                'excerpt' => $item['excerpt'],
                'content' => $item['content'],
                'status' => 'published',
            ]);

            if ($isNew) {
                // 新文章按当前时间发布，浏览量从 0 开始，不伪造数据
                $post->published_at = now();
                $post->views = 0;
            }

            if ($post->published_at === null) {
                $post->published_at = now();
            }

            $post->save();

            $post->tags()->sync(Tag::resolveIds($item['tags']));
        }

        $this->command?->info('已写入 '.count($posts).' 篇安全应急文章，重复执行会按 slug 覆盖正文。');

        // db:seed 默认包裹 WithoutModelEvents，模型事件不触发，这里显式刷新首页与导航缓存
        try {
            Cache::forget(AppServiceProvider::NAV_CACHE_KEY);
            Cache::forget(AppServiceProvider::HOME_STATS_CACHE_KEY);
        } catch (Throwable) {
            // 缓存不可用时忽略，下次请求会重新写入
        }
    }

    /**
     * 优先复用已有作者；库中还没有用户时创建一个随机密码的占位作者。
     */
    protected function author(): User
    {
        $author = User::query()->orderBy('id')->first();

        if ($author) {
            return $author;
        }

        $this->command?->warn('数据库里还没有用户，已创建占位作者 admin@example.com（密码随机，请先重置再登录后台）。');

        return User::create([
            'name' => '站长',
            'email' => 'admin@example.com',
            'password' => Hash::make(Str::random(32)),
        ]);
    }
}
