<?php

namespace Database\Seeders\Concerns;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Throwable;

/**
 * 按 slug 幂等写入文章的公共逻辑。
 *
 * 约定：data/*.php 里每项包含 title / slug / category / tags / excerpt / content。
 * 已存在的文章只覆盖标题、摘要与正文，不动发布时间和浏览量——
 * 线上补文章、重复执行 seeder 时不会把老文章改成「今天发布」、也不会把阅读量清零。
 */
trait SeedsPostData
{
    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function seedPostItems(array $items): void
    {
        $author = $this->author();

        foreach ($items as $item) {
            $post = Post::firstOrNew(['slug' => $item['slug']]);
            $isNew = ! $post->exists;

            $attributes = [
                'user_id' => $author->id,
                'category_id' => Category::query()->where('slug', $item['category'])->value('id'),
                'title' => $item['title'],
                'excerpt' => $item['excerpt'],
                'content' => $item['content'],
                'status' => $item['status'] ?? 'published',
            ];

            // 有封面才覆盖：数据里没写 cover 的文章，保留后台手工换过的图
            if (filled($item['cover'] ?? null)) {
                $attributes['cover_image'] = $item['cover'];
            }

            $post->fill($attributes);

            if ($isNew) {
                $post->views = 0;
            }

            if (array_key_exists('published_at', $item) && filled($item['published_at'])) {
                $post->published_at = Carbon::parse($item['published_at']);
            } elseif ($isNew && ($item['status'] ?? 'published') !== 'scheduled') {
                $post->published_at = now();
            }

            if ($post->published_at === null && ($attributes['status'] ?? '') === 'published') {
                $post->published_at = now();
            }

            $post->save();

            $post->tags()->sync(Tag::resolveIds($item['tags']));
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

    /**
     * db:seed 默认包裹 WithoutModelEvents，模型事件不触发，这里显式刷新首页与导航缓存。
     */
    protected function clearPostCaches(): void
    {
        try {
            Cache::forget(AppServiceProvider::NAV_CACHE_KEY);
            Cache::forget(AppServiceProvider::HOME_STATS_CACHE_KEY);
        } catch (Throwable) {
            // 缓存不可用时忽略，下次请求会重新写入
        }
    }
}
