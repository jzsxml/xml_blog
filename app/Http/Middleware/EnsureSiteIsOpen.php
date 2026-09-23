<?php

namespace App\Http\Middleware;

use App\Services\SiteSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 网站状态：后台把站点设为「维护中 / 已关闭」时，前台统一显示提示页。
 *
 * 放行规则：
 *  - 后台 /admin 与接口 /api 始终可用，否则维护期间自己也进不去、工具接口也会全挂；
 *  - 已登录用户（后台预览前台效果）可以正常访问；
 *  - 静态资源、上传文件等路径直接放行。
 *
 * 提示页返回 503，搜索引擎会视为临时不可用而暂不收录。
 */
class EnsureSiteIsOpen
{
    /**
     * 不参与拦截的路径前缀（后台前缀可在 .env 的 ADMIN_PATH 配置）。
     */
    protected const BYPASS_PREFIXES = ['api', 'up', 'storage', 'build', 'site-media'];

    public function handle(Request $request, Closure $next): Response
    {
        if (SiteSettings::isOpen() || $this->shouldBypass($request)) {
            return $next($request);
        }

        return response()->view('errors.site-status', [
            'siteName' => SiteSettings::siteName(),
            'logo' => SiteSettings::logoUrl(),
            'heading' => trim((string) SiteSettings::get('site_status_title')) ?: '站点维护中',
            'message' => trim((string) SiteSettings::get('site_status_message')),
            'contact' => trim((string) SiteSettings::get('site_status_contact')),
            'isMaintenance' => SiteSettings::status() === 'maintenance',
        ], 503);
    }

    /**
     * 是否需要跳过状态拦截。
     */
    protected function shouldBypass(Request $request): bool
    {
        if ($request->user() !== null) {
            return true;
        }

        $path = trim($request->path(), '/');

        $bypassPrefixes = array_merge([config('app.admin_path')], self::BYPASS_PREFIXES);

        foreach ($bypassPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        // 音乐盒的音频与封面：维护 / 关闭时已加载的播放器仍可继续取流
        return (bool) preg_match('#^music/\d+/(audio|cover)$#', $path);
    }
}
