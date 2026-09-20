<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\BilibiliVideoService;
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
     * { url, quality, format }
     */
    public function __invoke(Request $request, BilibiliVideoService $parser): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:'.BilibiliVideoService::MAX_URL_LENGTH],
            'quality' => ['nullable', 'integer', Rule::in(array_keys(BilibiliVideoService::QUALITIES))],
            'format' => ['nullable', 'string', Rule::in(array_keys(BilibiliVideoService::FORMATS))],
        ], [
            'url.required' => '请输入 B 站视频地址、BV 号或 av 号。',
        ], [
            'url' => '视频地址',
            'quality' => '清晰度',
            'format' => '输出格式',
        ]);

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
            return response()->json([
                'message' => $exception->getMessage(),
                'url' => $data['url'],
            ], 422);
        }

        return response()->json($result);
    }
}
