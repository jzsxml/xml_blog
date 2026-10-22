<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 基础安全响应头。
 *
 * 不设 CSP：站点有内联主题脚本、后台富文本与「页脚统计代码」，一刀切的 CSP 会把它们全挡掉；
 * 需要收紧时按工具页单独下发更稳妥。这里只放三个零副作用的头。
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // 静态文件由 Web 服务器直出（见 public/.htaccess），这两个头在 PHP 侧兜住其余响应
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // 防点击劫持：只允许同源页面嵌套；不限制内联脚本，避免影响现有主题脚本
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'");

        // 仅在 HTTPS 请求上声明 HSTS，避免本地 HTTP 调试被浏览器强制跳转
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
