<?php

namespace App\Http\Controllers\Api\Tools;

use App\Exceptions\WechatChannelsLinkException;
use App\Http\Controllers\Controller;
use App\Jobs\ParseShortVideoJob;
use App\Models\ToolRecord;
use App\Services\ShortVideoService;
use App\Services\VideoParseGuard;
use App\Support\AsyncTaskStatus;
use App\Support\ParseWechatContact;
use App\Support\UsesQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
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

        if ($parser->isWechatChannelsShare($data['url'])) {
            return response()->json([
                'message' => (string) config(
                    'short_video.wechat_channels.message',
                    '检测到微信视频号链接，暂不支持在线自动去水印，请添加博主微信并发送链接，人工协助处理。',
                ),
                'code' => 'wechat_channels',
                'contact' => $parser->wechatChannelsContact(),
            ], 422);
        }

        $guard->record($ip);

        $payload = [
            'url' => $data['url'],
            'platform' => $data['platform'] ?? null,
        ];

        if ($this->shouldQueueParse()) {
            return $this->queueParse($request, $payload, $ip, $guard);
        }

        try {
            $result = $parser->parse($payload['url'], $payload['platform']);
        } catch (WechatChannelsLinkException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'wechat_channels',
                'contact' => $exception->contact(),
            ], 422);
        } catch (InvalidArgumentException $exception) {
            return response()->json(
                ParseWechatContact::apiError($exception->getMessage(), [
                    'url' => $data['url'],
                    'quota' => $guard->quota($ip),
                ]),
                422,
            );
        } catch (RuntimeException $exception) {
            ToolRecord::log('short-video', $ip, $data['url'], null, null, $exception->getMessage(), $request->user()?->id);

            return response()->json(
                ParseWechatContact::apiError($exception->getMessage(), [
                    'url' => $data['url'],
                    'quota' => $guard->quota($ip),
                ]),
                422,
            );
        }

        // 记录本次解析（含完整返回结果），供前台「最近解析」回放与后台查看
        ToolRecord::log(
            'short-video',
            $ip,
            $data['url'],
            $result,
            $result['title'] ?? $result['desc'] ?? $result['platform_label'] ?? null,
            null,
            $request->user()?->id,
        );

        return response()->json([
            ...$result,
            'quota' => $guard->quota($ip),
        ]);
    }

    protected function shouldQueueParse(): bool
    {
        if (! config('short_video.parse_queue', true)) {
            return false;
        }

        return UsesQueue::available();
    }

    /**
     * @param  array{url: string, platform: string|null}  $payload
     */
    protected function queueParse(Request $request, array $payload, string $ip, VideoParseGuard $guard): JsonResponse
    {
        $taskId = (string) Str::uuid();

        AsyncTaskStatus::start($taskId, 'short-video', sha1($ip), 900);

        ParseShortVideoJob::dispatch(
            $taskId,
            $payload,
            $ip,
            $request->user()?->id,
        );

        return response()->json([
            'async' => true,
            'task_id' => $taskId,
            'poll_url' => route('api.tools.short-video.task', ['task' => $taskId]),
            'message' => '已提交后台解析，请稍候…',
            'quota' => $guard->quota($ip),
        ], 202);
    }
}
