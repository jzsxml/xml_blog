<?php

use App\Http\Middleware\EnsureAdminUser;
use App\Http\Middleware\EnsureSiteIsOpen;
use App\Http\Middleware\LogToolApiCall;
use App\Http\Middleware\RecordVisit;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('admin.login'));

        $middleware->alias([
            'admin.user' => EnsureAdminUser::class,
        ]);

        // 仅在显式配置 TRUSTED_PROXIES 时才信任反向代理，
        // 避免默认信任 X-Forwarded-For 导致访客 IP / 限流被伪造。
        $trustedProxies = trim((string) env('TRUSTED_PROXIES', ''));

        if ($trustedProxies !== '') {
            $middleware->trustProxies(at: array_values(array_filter(
                array_map('trim', explode(',', $trustedProxies)),
            )));
        }


        // 在线工具接口的记录：失败写后台「工具记录」，同时写 storage/logs/tools-*.log。
        // 放在接口组最外层，连 throttle 返回的 429 也能被记录下来。
        $middleware->api(prepend: [
            LogToolApiCall::class,
        ]);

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

        // 工具接口的未捕获异常：除了中间件记录的状态码，这里补一条带异常位置与调用栈的记录，
        // 排查线上「某个工具 500」时能直接看到炸在哪一行。校验失败（422）不会走这里，避免重复。
        $exceptions->report(function (\Throwable $exception): void {
            $request = request();

            if (! $request instanceof Request || ! $request->is('api/tools/*')) {
                return;
            }

            $trace = array_map(
                static fn (array $frame): string => ($frame['file'] ?? '?').':'.($frame['line'] ?? '?')
                    .' '.($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? ''),
                array_slice($exception->getTrace(), 0, 8),
            );

            Log::channel('tools')->error('[tool-api] '.json_encode([
                'path' => $request->path(),
                'route' => $request->route()?->getName(),
                'ip' => $request->ip(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'at' => $exception->getFile().':'.$exception->getLine(),
                'trace' => $trace,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        });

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
