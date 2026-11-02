<?php

namespace App\Http\Middleware;

use App\Models\ToolRecord;
use Closure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * 在线工具接口的统一记录：后台「工具记录」+ 运行日志。
 *
 * 1. 失败（4xx / 5xx / 异常）时写一条 ToolRecord，后台「工具记录」里能直接看到
 *    是哪个工具、哪次输入、什么原因失败的；控制器已经记过的不会重复写。
 * 2. 每个请求再写一行 JSON 到 storage/logs/tools-YYYY-MM-DD.log（状态码、耗时、IP、UA），
 *    只记字段名不记字段值，避免身份证号等内容落盘。
 *
 * 视频预览、m3u8 分片、试听代理这类高频请求成功时不写日志，只记录失败，避免把日志刷爆。
 */
final class LogToolApiCall
{
    /**
     * 高频流式代理：成功请求不写日志。
     */
    private const STREAM_PATTERNS = [
        'api/tools/short-video/stream',
        'api/tools/m3u8/*',
        'api/tools/music/stream',
    ];

    /**
     * 这些路由不是「工具」：读取记录、提交反馈、图形验证码，失败没有必要进工具记录。
     */
    private const SKIP_ROUTES = ['records', 'feedback'];

    /**
     * 失败记录里用来当「输入内容」的字段，按优先级取第一个非空值。
     */
    private const INPUT_FIELDS = [
        'url', 'domain', 'keyword', 'text', 'content',
        'phone', 'id_card', 'location', 'address', 'ip',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $status = $this->exceptionStatus($exception);

            $this->recordFailure($request, $status, [], $exception);
            $this->write($request, $status, $startedAt, [
                'exception' => $exception::class,
                'message' => Str::limit($exception->getMessage(), 300),
                'at' => $exception->getFile().':'.$exception->getLine(),
            ]);

            throw $exception;
        }

        $status = $response->getStatusCode();
        $context = $this->responseContext($response, $status);

        if ($status >= 400) {
            $this->recordFailure($request, $status, $context);
        }

        if ($this->shouldLog($request, $status)) {
            $this->write($request, $status, $startedAt, $context);
        }

        return $response;
    }

    /**
     * 失败请求补写一条后台「工具记录」，站长在后台就能看到哪个工具、什么输入、为什么失败。
     *
     * 控制器自己已经记录过的（ToolRecord::log 会打标记）不重复写。
     *
     * @param  array<string, mixed>  $context
     */
    private function recordFailure(Request $request, int $status, array $context, ?Throwable $exception = null): void
    {
        if ($request->attributes->get('tool_recorded')) {
            return;
        }

        $tool = $this->toolKey($request);

        if ($tool === null) {
            return;
        }

        $message = (string) ($context['message'] ?? '');

        if ($message === '' && $exception !== null) {
            $message = $exception->getMessage();
        }

        if ($message === '' || ($status === 429 && str_contains($message, 'Too Many Attempts'))) {
            $message = match (true) {
                $status === 429 => '请求过于频繁，已触发限流。',
                $status === 422 => '参数校验未通过。',
                default => '请求失败（HTTP '.$status.'）',
            };
        }

        // 校验失败的原始提示可能是英文，补上出错的字段名，后台排查时更直观
        if ($status === 422 && ! empty($context['error_fields'])) {
            $message .= ' 字段：'.implode('、', (array) $context['error_fields']);
        }

        $ip = (string) $request->ip();
        $input = $this->inputOf($request);
        $message = mb_substr($message, 0, 500);

        try {
            // 同一 IP 对同一工具、同样的输入、一分钟内重复失败只留一条，避免用户狂点按钮把记录刷屏
            $duplicated = ToolRecord::query()
                ->where('tool', $tool)
                ->where('ip', mb_substr($ip, 0, 45))
                ->where('status', 'failed')
                ->where('input', mb_substr(trim($input), 0, 500))
                ->where('message', $message)
                ->where('created_at', '>=', now()->subMinute())
                ->exists();

            if ($duplicated) {
                return;
            }

            ToolRecord::log(
                tool: $tool,
                ip: $ip,
                input: $input,
                result: null,
                title: null,
                message: $message,
                userId: $request->user()?->id,
            );
        } catch (Throwable) {
            // 记录失败不能影响接口本身的返回（例如数据库临时不可用）
        }
    }

    /**
     * 从路由名（api.tools.xxx）取工具标识；不是工具接口的返回 null。
     */
    private function toolKey(Request $request): ?string
    {
        $name = (string) $request->route()?->getName();

        if (! str_starts_with($name, 'api.tools.') || str_contains($name, '.captcha')) {
            return null;
        }

        $key = explode('.', Str::after($name, 'api.tools.'))[0];

        if ($key === '' || in_array($key, self::SKIP_ROUTES, true)) {
            return null;
        }

        return $key;
    }

    /**
     * 失败记录里的「输入内容」：取请求中最能代表这次查询的字段，兜底用「方法 + 路径」。
     */
    private function inputOf(Request $request): string
    {
        foreach (self::INPUT_FIELDS as $field) {
            $value = $request->input($field);

            if (is_string($value) && trim($value) !== '') {
                return $value;
            }
        }

        return $request->method().' '.$request->path();
    }

    private function shouldLog(Request $request, int $status): bool
    {
        // 失败一律记录；成功是否记录由 TOOL_LOG_SUCCESS 控制
        if ($status >= 400) {
            return true;
        }

        if (! (bool) config('tool_log.success', true)) {
            return false;
        }

        return ! $request->is(...self::STREAM_PATTERNS);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function write(Request $request, int $status, float $startedAt, array $extra = []): void
    {
        $context = array_filter([
            'method' => $request->method(),
            'path' => $request->path(),
            'route' => $request->route()?->getName(),
            'status' => $status,
            'ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'ip' => $request->ip(),
            'ua' => Str::limit((string) $request->userAgent(), 160, '…'),
            // 只记字段名：身份证、手机号、地址等内容不落日志
            'fields' => array_keys($request->all()),
        ] + $extra, static fn ($value): bool => $value !== null && $value !== '' && $value !== []);

        $level = match (true) {
            $status >= 500 => 'error',
            $status >= 400 => 'warning',
            default => 'info',
        };

        Log::channel('tools')->log(
            $level,
            '[tool-api] '.json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function responseContext(Response $response, int $status): array
    {
        if ($status < 400 || ! $response instanceof JsonResponse) {
            return [];
        }

        $data = $response->getData(true);

        if (! is_array($data)) {
            return [];
        }

        return [
            'message' => Str::limit((string) ($data['message'] ?? ''), 300),
            'error_fields' => isset($data['errors']) && is_array($data['errors'])
                ? array_keys($data['errors'])
                : [],
        ];
    }

    private function exceptionStatus(Throwable $exception): int
    {
        if ($exception instanceof ValidationException) {
            return (int) ($exception->status ?? 422);
        }

        if ($exception instanceof HttpResponseException) {
            return $exception->getResponse()->getStatusCode();
        }

        if ($exception instanceof HttpExceptionInterface) {
            return $exception->getStatusCode();
        }

        return 500;
    }
}
