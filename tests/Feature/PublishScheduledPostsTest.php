<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PublishScheduledPostsTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_post_is_hidden_until_publish_time(): void
    {
        Carbon::setTestNow('2026-11-30 10:00:00');

        $user = User::factory()->create();

        $post = Post::create([
            'user_id' => $user->id,
            'title' => '定时测试',
            'slug' => 'scheduled-test',
            'content' => '<p>正文</p>',
            'status' => 'scheduled',
            'published_at' => now()->addHour(),
        ]);

        $this->assertFalse($post->fresh()->isVisibleOnSite());
        $this->assertSame(0, Post::query()->published()->count());

        Carbon::setTestNow('2026-11-30 11:00:01');

        $this->assertTrue($post->fresh()->isVisibleOnSite());
        $this->assertSame(1, Post::query()->published()->count());
    }

    public function test_command_promotes_scheduled_posts_to_published(): void
    {
        Carbon::setTestNow('2026-11-30 12:00:00');

        $user = User::factory()->create();

        Post::create([
            'user_id' => $user->id,
            'title' => '已到点',
            'slug' => 'due-post',
            'content' => '<p>正文</p>',
            'status' => 'scheduled',
            'published_at' => now()->subMinute(),
        ]);

        $this->artisan('posts:publish-scheduled')->assertSuccessful();

        $this->assertDatabaseHas('posts', [
            'slug' => 'due-post',
            'status' => 'published',
        ]);
    }
}