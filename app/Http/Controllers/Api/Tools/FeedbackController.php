<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolFeedback;
use App\Services\CaptchaService;
use App\Services\ToolFeedbackGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class FeedbackController extends Controller
{
    /**
     * 提交工具问题反馈。
     *
     * POST /api/tools/feedback
     *
     * 顺序：限流检查 → 验证码 → 字段校验 → 入库。
     * 限流放在最前面，避免被刷时还在生成/校验验证码。
     */
    public function __invoke(Request $request, CaptchaService $captcha, ToolFeedbackGuard $guard): JsonResponse
    {
        $ip = (string) $request->ip();
        $quota = $guard->inspect($ip);

        if (! $quota['allowed']) {
            return response()->json([
                'message' => $quota['message'],
                'quota' => $quota,
            ], 429);
        }

        $check = $captcha->verify(
            (string) $request->input('captcha_challenge', ''),
            (string) $request->input('captcha_answer', ''),
        );

        if (! $check['ok']) {
            return response()->json([
                'message' => $check['message'],
                // 验证码被作废（过期 / 错太多次）时前端要重新拉一张
                'captcha_consumed' => $check['consumed'],
                'quota' => $quota,
            ], 422);
        }

        $min = (int) config('tool_feedback.content.min', 10);
        $max = (int) config('tool_feedback.content.max', 500);

        $data = $request->validate([
            'tool' => ['required', 'string', Rule::in(array_keys(ToolFeedback::tools()))],
            'category' => ['required', 'string', Rule::in(array_keys(ToolFeedback::categories()))],
            'content' => ['required', 'string', "min:{$min}", "max:{$max}"],
            'contact' => ['nullable', 'string', 'max:100'],
            'page_url' => ['nullable', 'string', 'max:255'],
        ], [
            'tool.required' => '未能识别当前工具，请刷新页面后重试。',
            'tool.in' => '未能识别当前工具，请刷新页面后重试。',
            'category.required' => '请选择问题类型。',
            'category.in' => '问题类型不正确，请重新选择。',
            'content.required' => '请描述一下遇到的问题。',
            'content.min' => "问题描述至少 {$min} 个字，方便我们定位。",
            'content.max' => "问题描述最多 {$max} 个字。",
            'contact.max' => '联系方式最多 100 个字符。',
        ]);

        $feedback = ToolFeedback::create([
            'tool' => $data['tool'],
            'tool_label' => ToolFeedback::labelFor($data['tool']),
            'category' => $data['category'],
            'content' => trim($data['content']),
            'contact' => filled($data['contact'] ?? null) ? trim((string) $data['contact']) : null,
            'page_url' => $this->normalizeUrl($data['page_url'] ?? null),
            'ip' => $ip,
            'user_agent' => Str::limit((string) $request->userAgent(), 255, ''),
            'status' => ToolFeedback::STATUS_PENDING,
        ]);

        $guard->record($ip);
        $this->pruneOld($ip);

        return response()->json([
            'message' => '已收到，感谢反馈！我们会尽快排查。',
            'id' => $feedback->id,
            'quota' => $guard->inspect($ip),
        ], 201);
    }

    /**
     * 只保留路径与查询串：完整 URL 里可能带无关的跟踪参数，落库也不需要域名。
     */
    protected function normalizeUrl(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $path = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        $query = parse_url($url, PHP_URL_QUERY);
        $normalized = str_starts_with($path, '/') ? $path : '/'.$path;

        if (is_string($query) && $query !== '') {
            $normalized .= '?'.$query;
        }

        return Str::limit($normalized, 255, '');
    }

    /**
     * 同 IP 只保留最近的若干条，防止有人反复提交把后台刷爆。
     */
    protected function pruneOld(string $ip): void
    {
        $keep = max(1, (int) config('tool_feedback.keep_per_ip', 30));

        $ids = ToolFeedback::query()
            ->where('ip', $ip)
            ->latest('id')
            ->skip($keep)
            ->take(50)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            ToolFeedback::query()->whereIn('id', $ids)->delete();
        }
    }
}
