<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| 定时任务
|--------------------------------------------------------------------------
|
| 生效方式：服务器上由 cron 每分钟执行 php artisan schedule:run（宝塔「计划任务」里加一条即可）。
|
*/

// 热榜采集：每 20 分钟一次。Laravel 只提供 everyMinute / Two / Three / Four / Five / Ten /
// Fifteen / ThirtyMinutes 这些预设，没有 everyTwentyMinutes，所以这里直接写 cron 表达式。
//
// withoutOverlapping 防止上一次没结束又叠加启动。锁时长必须**大于**采集间隔：
// 之前设 15 分钟（小于 20 分钟间隔），一旦某次采集卡在慢查询上，锁过期后新的进程会再起一轮，
// 20 分钟内叠两三个进程，内存越用越多，最后整台机器被 OOM（表现为「每隔一小时左右挂一次」）。
// 45 分钟 ≈ 两轮间隔 + 一次采集预算，保证同一时刻只有一个采集进程在跑。
// 进程级还有兜底：config('hot.time_budget') 限制单轮总时长，config('hot.memory_limit') 限制内存。
//
// sendOutputTo 把采集结果写到日志（覆盖写入，只保留最近一次），方便排查。
Schedule::command('hot:fetch')
    ->cron('*/20 * * * *')
    ->withoutOverlapping(45)
    ->sendOutputTo(storage_path('logs/hot-fetch.log'));

// 定时文章：每分钟检查一次，到点后将 status 从 scheduled 改为 published（前台列表本身也按 published_at 过滤）。
Schedule::command('posts:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->appendOutputTo(storage_path('logs/posts-scheduled.log'));
