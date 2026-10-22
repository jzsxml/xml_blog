<?php

use App\Http\Middleware\EnsureSiteIsOpen;
use App\Http\Middleware\RecordVisit;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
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

        // 仅在显式配置 TRUSTED_PROXIES 时才信任反向代理，
        // 避免默认信任 X-Forwarded-For 导致访客 IP / 限流被伪造。
        $trustedProxies = trim((string) env('TRUSTED_PROXIES', ''));

        if ($trustedProxies !== '') {
            $middleware->trustProxies(at: array_values(array_filter(
                array_map('trim', explode(',', $trustedProxies)),
            )));
        }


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

        // 数据库不可用（MySQL 挂了 / 连接被拒 / 连接数打满）时返回 503 + Retry-After，
        // 而不是把 500 和堆栈甩给访客与爬虫：503 会被搜索引擎当作「临时不可用」稍后再来，
        // 500 则可能被记为长期故障。
        $exceptions->render(function (QueryException $exception, Request $request) {
            $driverCode = (string) ($exception->getPrevious()?->getCode() ?? '');
            $message = $exception->getMessage();

            $databaseDown = in_array($driverCode, ['2002', '2003', '2013', '1040', '1045'], true)
                || str_contains($message, 'Connection refused')
                || str_contains($message, 'Too many connections')
                || str_contains($message, 'server has gone away')
                || str_contains($message, 'database is locked');

            if (! $databaseDown) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => '服务暂时不可用，请稍后重试。'], 503);
            }

            // 503 页面不查库、不依赖构建产物，保证数据库挂掉时它自己一定能渲染出来
            return response()
                ->view('errors.503', [], 503)
                ->header('Retry-After', '60')
                ->header('Cache-Control', 'no-store');
        });
    })->create();
