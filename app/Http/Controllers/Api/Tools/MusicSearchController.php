<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\Music\MetingException;
use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * 音乐搜索：一次搜索并行查多个平台。
 *
 * POST /api/tools/music/search
 * {
 *   keyword: string,
 *   sites?: string[],     // 留空表示搜索全部已接入平台
 *   page?: int
 * }
 *
 * 单个平台失败不会让整次搜索失败，失败原因会出现在返回的 errors 里。
 */
class MusicSearchController extends Controller
{
    public function __invoke(Request $request, MusicService $music): JsonResponse
    {
        $data = $request->validate([
            'keyword' => ['required', 'string', 'max:100'],
            'sites' => ['nullable', 'array', 'max:5'],
            'sites.*' => ['string', 'max:32'],
            'page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ], [], [
            'keyword' => '关键词',
            'sites' => '平台',
            'page' => '页码',
        ]);

        /** @var array<int, string> $sites */
        $sites = array_values(array_map('strval', (array) ($data['sites'] ?? [])));

        try {
            $payload = $music->search((string) $data['keyword'], $sites, (int) ($data['page'] ?? 1));
        } catch (MetingException $exception) {
            // 关键词不合法之类的问题走 422 + errors，前端统一按表单错误展示
            if ($exception->status() === 422) {
                throw ValidationException::withMessages(['keyword' => $exception->getMessage()]);
            }

            return response()->json(['message' => $exception->getMessage()], $exception->status());
        }

        return response()->json($payload);
    }
}
