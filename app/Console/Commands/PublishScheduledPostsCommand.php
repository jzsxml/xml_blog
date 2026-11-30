<?php

namespace App\Console\Commands;

use App\Models\Post;
use Illuminate\Console\Command;

class PublishScheduledPostsCommand extends Command
{
    protected $signature = 'posts:publish-scheduled';

    protected $description = '将已到发布时间的定时文章状态更新为已发布';

    public function handle(): int
    {
        $posts = Post::query()
            ->where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderBy('published_at')
            ->get();

        if ($posts->isEmpty()) {
            $this->components->info('没有需要发布的定时文章。');

            return self::SUCCESS;
        }

        foreach ($posts as $post) {
            $post->update(['status' => 'published']);
        }

        $this->components->info('已发布 '.$posts->count().' 篇定时文章。');

        return self::SUCCESS;
    }
}