<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\Music\MetingException;
use App\Services\MusicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 取某首歌的试听地址。
 *
 * POST /api/tools/music/play
 * { site: string, id: string }
 *
 * 返回的是站内签名代理地址（见 MusicService::resolveStream），不是平台直链。
 */
class MusicPlayController extends Controller
{
    public function __invoke(Request $request, MusicService $music): JsonResponse
    {
        $data = $request->validate([
            'site' => ['required', 'string', 'max:32'],
            'id' => ['required', 'string', 'max:128'],
        ], [], [
            'site' => '平台',
            'id' => '歌曲',
        ]);

        try {
            $payload = $music->resolveStream((string) $data['site'], (string) $data['id']);
        } catch (MetingException $exception) {
            // 「需要付费」「该平台不支持试听」都是预期结果，统一按 422 提示处理，
            // 只有服务侧的问题（5xx）才保留原状态，便于前端区分「换一首」还是「等服务恢复」
            $status = $exception->status() >= 500 ? $exception->status() : 422;

            return response()->json(['message' => $exception->getMessage()], $status);
        }

        return response()->json($payload);
    }
}
