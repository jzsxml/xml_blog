<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\VideoParseGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VideoCaptchaController extends Controller
{
    /**
     * 视频解析的配额状态与验证码。
     *
     * GET /api/tools/video/captcha
     *
     * 只读接口：不消耗解析配额，需要验证码时返回一张新的 SVG 验证码。
     */
    public function __invoke(Request $request, VideoParseGuard $guard): JsonResponse
    {
        return response()->json($guard->status((string) $request->ip(), withCaptcha: true));
    }
}
