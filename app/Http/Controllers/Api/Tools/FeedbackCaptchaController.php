<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\CaptchaService;
use App\Services\ToolFeedbackGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeedbackCaptchaController extends Controller
{
    /**
     * 工具问题反馈：配额状态 + 验证码。
     *
     * GET /api/tools/feedback/captcha
     *
     * 只读接口：打开反馈弹层时调用，不发验证码不占用限流次数。
     */
    public function __invoke(Request $request, CaptchaService $captcha, ToolFeedbackGuard $guard): JsonResponse
    {
        $limits = (array) config('tool_feedback.limits', []);
        $quota = $guard->inspect((string) $request->ip());

        return response()->json([
            'captcha' => $captcha->issue(
                (int) ($limits['captcha_ttl'] ?? 300),
                (int) ($limits['captcha_tries'] ?? 5),
            ),
            'quota' => $quota,
        ]);
    }
}
