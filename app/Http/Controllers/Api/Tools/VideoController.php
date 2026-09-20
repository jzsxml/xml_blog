<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\BilibiliVideoService;
use App\Services\VideoParseGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class VideoController extends Controller
{
    /**
     * B 站视频解析。
     *
     * POST /api/tools/video
     * { url, quality, format, captcha_challenge, captcha_code }
     *
     * 防护顺序：限流（冷却 / 每分钟 / 每日）→ 参数校验 → 人机验证 → 计数 → 解析。
     * 参数校验放在人机验证之前，避免用户因为地址写错而白白浪费一次验证码。
     */
    public function __invoke(
        Request $request,
        BilibiliVideoService $parser,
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
            'url' => ['required', 'string', 'max:'.BilibiliVideoService::MAX_URL_LENGTH],
            'quality' => ['nullable', 'integer', Rule::in(array_keys(BilibiliVideoService::QUALITIES))],
            'format' => ['nullable', 'string', Rule::in(array_keys(BilibiliVideoService::FORMATS))],
            'captcha_challenge' => ['nullable', 'string', 'max:64'],
            'captcha_code' => ['nullable', 'string', 'max:8'],
        ], [
            'url.required' => '请输入 B 站视频地址、BV 号或 av 号。',
        ], [
            'url' => '视频地址',
            'quality' => '清晰度',
            'format' => '输出格式',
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

        // 从这里开始会真正请求 B 站，计入每日解析配额
        $guard->record($ip);

        try {
            $result = $parser->parse(
                $data['url'],
                (int) ($data['quality'] ?? 64),
                $data['format'] ?? 'mp4',
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        } catch (RuntimeException $exception) {
            // 地址本身合法，问题出在 B 站侧（视频失效、限区、需要权限等）
            ToolRecord::log('video', $ip, $data['url'], null, null, $exception->getMessage(), $request->user()?->id);

            return response()->json([
                'message' => $exception->getMessage(),
                'url' => $data['url'],
                'quota' => $guard->quota($ip),
            ], 422);
        }

        // 记录本次解析（含完整返回结果），供前台「最近解析」回放与后台查看
        ToolRecord::log(
            'video',
            $ip,
            $data['url'],
            $result,
            $result['title'] ?? null,
            null,
            $request->user()?->id,
        );

        return response()->json([
            ...$result,
            'quota' => $guard->quota($ip),
        ]);
    }
}
