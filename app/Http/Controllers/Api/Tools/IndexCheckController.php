<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\SiteIndexService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;

class IndexCheckController extends Controller
{
    /**
     * 网站收录查询（百度 / 必应 / 搜狗 / 360 的 site: 收录量）。
     *
     * POST /api/tools/index-check
     * { domain: string, force?: bool }
     *
     * 四家都没有公开的收录量接口，这里是服务端抓结果页解析出的估算值：
     * 取不到时返回 blocked / no_count / error 并附原因，不会编造数字。
     * force=true 跳过缓存强制重抓。
     */
    public function __invoke(Request $request, SiteIndexService $service): JsonResponse
    {
        $data = $request->validate([
            'domain' => ['required', 'string', 'max:'.SiteIndexService::MAX_INPUT_LENGTH],
            'force' => ['nullable', 'boolean'],
        ], [], ['domain' => '域名']);

        try {
            $payload = $service->check((string) $data['domain'], (bool) ($data['force'] ?? false));
        } catch (InvalidArgumentException $exception) {
            ToolRecord::log(
                'index-check',
                (string) $request->ip(),
                (string) $data['domain'],
                null,
                null,
                $exception->getMessage(),
                $request->user()?->id,
            );

            throw ValidationException::withMessages(['domain' => $exception->getMessage()]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }

        ToolRecord::log(
            'index-check',
            (string) $request->ip(),
            $payload['domain'],
            $payload,
            $payload['domain'],
            null,
            $request->user()?->id,
        );

        return response()->json($payload);
    }
}
