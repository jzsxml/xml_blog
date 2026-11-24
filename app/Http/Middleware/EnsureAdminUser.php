<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * 配置了 ADMIN_EMAIL 时，仅该邮箱可访问后台（防止误建账号获得管理权限）。
 */
class EnsureAdminUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = trim((string) config('app.admin_email', ''));

        if ($allowed === '') {
            return $next($request);
        }

        $user = $request->user();

        if ($user !== null && strcasecmp((string) $user->email, $allowed) === 0) {
            return $next($request);
        }

        if ($user !== null) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        abort(403, '当前账号无权访问后台。');
    }
}