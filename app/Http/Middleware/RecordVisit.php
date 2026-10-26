<?php

namespace App\Http\Middleware;

use App\Models\Visit;
use App\Services\IpLookupService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * 访客记录：把前台浏览与后台登录 / 操作写入 visits 表。
 *
 * 前台只记录返回 HTML 的 GET 页面；后台额外记录表单提交（POST / PUT / PATCH / DELETE），
 * 用 area 字段区分来源。接口、静态资源、下载等路径直接跳过；
 * 同一 IP 在去重窗口内对同一路径的同一操作只记一次，避免反复刷新产生大量重复数据。
 */
class RecordVisit
{
    /**
     * 同一 IP + 路径 + 方法的去重窗口（秒）。
     */
    public const DEDUPE_SECONDS = 600;

    /**
     * 不参与记录的路径前缀（静态资源 / 接口 / 下载）。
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
        // 压测 / 活动期间可以在 .env 里整站关掉，页面完全不受影响
        if (! config('app.visit_recording')) {
            return;
        }

        if ($response->getStatusCode() >= 400) {
            return;
        }

        if ($this->shouldSkip($request)) {
            return;
        }

        $method = strtoupper($request->getMethod());
        $isRead = in_array($method, ['GET', 'HEAD'], true);

        // 前台只有 HTML 页面才算一次浏览；后台表单单据提交多为 302 跳转，
        // 这里只排除 JSON 响应，其它 2xx / 3xx 都记成一次操作。
        if ($isRead && ! $this->isHtml($response)) {
            return;
        }

        if (! $isRead && $this->isJson($response)) {
            return;
        }

        // 登录失败也返回 302，只看响应无法区分；会话里没有用户说明这次没登进去，不记
        if ($this->isFailedLogin($request)) {
            return;
        }

        // 先过速率闸门：超过每分钟上限的访问直接不记，宁可少统计也不能把写库排到卡死
        if (! $this->withinRateLimit()) {
            return;
        }

        $path = '/'.ltrim($request->path(), '/');
        $ip = (string) $request->ip();
        // 方法进 key：GET /admin/login 与 POST /admin/login 是两件事，不互相顶掉
        $cacheKey = 'visit-log:'.md5($ip.'|'.$method.'|'.$path);

        // add 是原子的「不存在才写入」：并发下同一个 IP + 路径只有一个请求能拿到 true，
        // 避免原来的 has + put 之间被多个请求同时穿过，写出成倍重复记录。
        if (! Cache::add($cacheKey, true, self::DEDUPE_SECONDS)) {
            return;
        }

        try {
            $location = app(IpLookupService::class)->locate($ip);
            $agent = $request->userAgent();

            Visit::create([
                'ip' => $ip,
                'scope' => $location['scope'],
                'country' => $location['country'],
                'province' => $location['province'],
                'city' => $location['city'],
                'isp' => $location['isp'],
                'area' => $this->areaOf($request),
                'method' => $method,
                'path' => mb_substr($path, 0, 255),
                'referer' => $this->truncate($request->headers->get('referer'), 500),
                'user_agent' => $this->truncate($agent, 500),
                'is_bot' => Visit::isBotAgent($agent),
                // 只有在会话可用时才尝试取登录用户，避免命令行等上下文报错
                'user_id' => $request->hasSession() ? $request->user()?->id : null,
                'visited_at' => now(),
            ]);
        } catch (Throwable) {
            // 写库失败（锁等待超时等）就丢掉这一条，不重试、不影响已经发出的响应
            Cache::forget($cacheKey);
        }
    }

    /**
     * 每分钟写库条数上限（0 表示不限）。
     *
     * 用缓存计数器而不是数据库计数，代价只有一次缓存读写，不会反过来加压数据库。
     */
    protected function withinRateLimit(): bool
    {
        $limit = (int) config('app.visit_max_per_minute');

        if ($limit <= 0) {
            return true;
        }

        $bucket = 'visit-rate:'.now()->format('YmdHi');

        // 本分钟的第一笔：add 成功即通过，同时把计数器立起来（90 秒后自动过期）
        if (Cache::add($bucket, 1, 90)) {
            return true;
        }

        return (int) Cache::increment($bucket) <= $limit;
    }

    /**
     * 只记录 HTML 页面，跳过 JSON、图片、附件等响应。
     */
    protected function isHtml(Response $response): bool
    {
        return str_contains((string) $response->headers->get('content-type'), 'text/html');
    }

    /**
     * 是否为 JSON 响应（接口 / AJAX）。
     */
    protected function isJson(Response $response): bool
    {
        return str_contains((string) $response->headers->get('content-type'), 'json');
    }

    /**
     * 本次请求是否是一次失败的登录提交。
     */
    protected function isFailedLogin(Request $request): bool
    {
        if (! $request->isMethod('POST') || ! $request->routeIs('admin.login.attempt')) {
            return false;
        }

        return ! Auth::check();
    }

    /**
     * 访问来源：是否落在后台路径下。
     */
    protected function areaOf(Request $request): string
    {
        $admin = trim((string) config('app.admin_path'), '/');
        $path = trim($request->path(), '/');

        if ($admin === '') {
            return Visit::AREA_FRONT;
        }

        return $path === $admin || str_starts_with($path, $admin.'/')
            ? Visit::AREA_ADMIN
            : Visit::AREA_FRONT;
    }

    /**
     * 是否为不需要记录的路径。
     */
    protected function shouldSkip(Request $request): bool
    {
        $path = trim($request->path(), '/');

        foreach (self::EXCLUDED as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        // 访客记录页自身不记：否则每刷新一次列表就多一条，还会把「清空」刚删掉的记录又写回来
        $visitsPath = trim(trim((string) config('app.admin_path'), '/').'/visits', '/');

        if ($path === $visitsPath || str_starts_with($path, $visitsPath.'/')) {
            return true;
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
