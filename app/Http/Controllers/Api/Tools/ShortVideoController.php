<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\ShortVideoService;
use App\Services\VideoParseGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class ShortVideoController extends Controller
{
    /**
     * 短视频去水印解析。
     *
     * POST /api/tools/short-video
     * { url, platform, captcha_challenge, captcha_code }
     *
     * 与 B 站解析共用同一套限流与人机验证（VideoParseGuard）。
     */
    public function __invoke(
        Request $request,
        ShortVideoService $parser,
        VideoParseGuard $guard,
    ): JsonResponse {
        $ip = (string) $request->ip();

        $state = $guard->inspect($ip);

        if (! $state['allowed']) {
            return response()->json([
                'message' => $state['message'],
                'retry_after' => $state['retry_after'],
                'captcha_required' => $state['captcha_required'],
                'quota' => $state['quota'],
            ], 429);
        }

        $data = $request->validate([
            'url' => ['required', 'string', 'max:'.ShortVideoService::MAX_URL_LENGTH],
            'platform' => ['nullable', 'string', Rule::in(array_keys(ShortVideoService::supportedPlatforms()))],
            'captcha_challenge' => ['nullable', 'string', 'max:64'],
            'captcha_code' => ['nullable', 'string', 'max:8'],
        ], [
            'url.required' => '请输入短视频分享链接。',
        ], [
            'url' => '分享链接',
            'platform' => '平台',
            'captcha_code' => '验证码',
        ]);

        if ($state['captcha_required']) {
            $check = $guard->verifyCaptcha(
                (string) ($data['captcha_challenge'] ?? ''),
                (string) ($data['captcha_code'] ?? ''),
                $ip,
            );

            if (! $check['ok']) {
                return response()->json([
                    'message' => $check['message'],
                    'captcha_required' => true,
                    'captcha_consumed' => $check['consumed'],
                    'quota' => $guard->quota($ip),
                ], 422);
            }
        }

        $guard->record($ip);

        try {
            $result = $parser->parse($data['url'], $data['platform'] ?? null);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'url' => $data['url'],
                'quota' => $guard->quota($ip),
            ], 422);
        }

        return response()->json([
            ...$result,
            'quota' => $guard->quota($ip),
        ]);
    }
}
