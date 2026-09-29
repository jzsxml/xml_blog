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
// withoutOverlapping 防止上一次没结束又叠加启动；
// 必须带上过期时间：默认锁 24 小时才失效，某次采集被 kill（重启 / OOM）后会一直跳过后续采集；
// 锁的时长要小于采集间隔，否则会挡住下一轮采集。
// sendOutputTo 把采集结果写到日志（覆盖写入，只保留最近一次），方便排查。
Schedule::command('hot:fetch')
    ->cron('*/20 * * * *')
    ->withoutOverlapping(15)
    ->sendOutputTo(storage_path('logs/hot-fetch.log'));
