<?php

use App\Http\Middleware\EnsureSiteIsOpen;
use App\Http\Middleware\RecordVisit;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('admin.login'));

        // 前台访客记录（后台 / 接口 / 下载等路径会自动跳过）
        $middleware->web(append: [
            RecordVisit::class,
            // 网站状态：维护中 / 已关闭时前台显示提示页（后台与接口放行）
            EnsureSiteIsOpen::class,
            // 基础安全头（nosniff / Referrer-Policy / Permissions-Policy）
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
