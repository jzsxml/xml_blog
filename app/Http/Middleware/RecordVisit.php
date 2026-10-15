<?php

namespace App\Http\Middleware;

use App\Models\Visit;
use App\Services\IpLookupService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * 访客记录：把前台页面的正常访问写入 visits 表。
 *
 * 只记录 GET 且返回 HTML 的请求，后台 / 接口 / 文件下载等路径直接跳过；
 * 同一 IP 在去重窗口内访问同一路径只记一次，避免反复刷新产生大量重复数据。
 */
class RecordVisit
{
    /**
     * 同一 IP + 路径的去重窗口（秒）。
     */
    public const DEDUPE_SECONDS = 600;

    /**
     * 不参与记录的路径前缀（后台前缀可在 .env 的 ADMIN_PATH 配置）。
     */
    protected const EXCLUDED = ['api', 'up', 'storage', 'build', 'download'];

    public function handle(Request $request, Closure $next): Response
    {
        // 真正的记录放到 terminate()：不占用页面响应时间
        return $next($request);
    }

    /**
     * 响应发送给浏览器之后才写访客记录。
     *
     * 记录包含一次数据库写入，IP 归属地查询还要读离线库；放在响应之后，
     * 这部分耗时就不会算进「页面加载时间」，慢库 / 慢磁盘时体感差别很明显。
     */
    public function terminate(Request $request, Response $response): void
    {
        try {
            $this->record($request, $response);
        } catch (Throwable) {
            // 访客记录失败不应影响正常访问
        }
    }

    /**
     * 写入一条访客记录。
     */
    protected function record(Request $request, Response $response): void
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() >= 400) {
            return;
        }

        if (! $this->isHtml($response) || $this->shouldSkip($request)) {
            return;
        }

        $path = '/'.ltrim($request->path(), '/');
        $ip = (string) $request->ip();
        $cacheKey = 'visit-log:'.md5($ip.'|'.$path);

        if (Cache::has($cacheKey)) {
            return;
        }

        $location = app(IpLookupService::class)->locate($ip);
        $agent = $request->userAgent();

        Visit::create([
            'ip' => $ip,
            'scope' => $location['scope'],
            'country' => $location['country'],
            'province' => $location['province'],
            'city' => $location['city'],
            'isp' => $location['isp'],
            'path' => mb_substr($path, 0, 255),
            'referer' => $this->truncate($request->headers->get('referer'), 500),
            'user_agent' => $this->truncate($agent, 500),
            'is_bot' => Visit::isBotAgent($agent),
            // 只有在会话可用时才尝试取登录用户，避免命令行等上下文报错
            'user_id' => $request->hasSession() ? $request->user()?->id : null,
            'visited_at' => now(),
        ]);

        Cache::put($cacheKey, true, self::DEDUPE_SECONDS);
    }

    /**
     * 只记录 HTML 页面，跳过 JSON、图片、附件等响应。
     */
    protected function isHtml(Response $response): bool
    {
        return str_contains((string) $response->headers->get('content-type'), 'text/html');
    }

    /**
     * 是否为不需要记录的路径。
     */
    protected function shouldSkip(Request $request): bool
    {
        $path = trim($request->path(), '/');

        $excludedPrefixes = array_merge([config('app.admin_path')], self::EXCLUDED);

        foreach ($excludedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        // 收藏夹外链跳转只做点击统计，不算页面浏览
        return (bool) preg_match('#^bookmarks/\d+/go$#', $path);
    }

    protected function truncate(?string $value, int $length): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $length);
    }
}
