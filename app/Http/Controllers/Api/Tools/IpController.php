<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\IpLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class IpController extends Controller
{
    /**
     * IP 归属地与格式查询。
     *
     * POST /api/tools/ip
     * { ip?: string }  留空则查询当前访问者 IP
     */
    public function __invoke(Request $request, IpLookupService $lookup): JsonResponse
    {
        $data = $request->validate([
            'ip' => ['nullable', 'string', 'max:64'],
        ], [], ['ip' => 'IP 地址']);

        $ip = trim((string) ($data['ip'] ?? ''));
        $isSelf = $ip === '';

        if ($isSelf) {
            $ip = (string) $request->ip();
        }

        try {
            $result = $lookup->lookup($ip);
        } catch (InvalidArgumentException $exception) {
            ToolRecord::log('ip', (string) $request->ip(), $ip, null, null, $exception->getMessage(), $request->user()?->id);

            throw ValidationException::withMessages(['ip' => $exception->getMessage()]);
        }

        $payload = [
            'queried_self' => $isSelf,
            'database' => $lookup->databaseInfo(),
            ...$result,
        ];

        // 记录本次查询（含完整返回结果），供前台「最近查询」回放与后台查看
        ToolRecord::log(
            'ip',
            (string) $request->ip(),
            (string) ($payload['ip'] ?? $ip),
            $payload,
            $payload['location']['text'] ?? $payload['scope'] ?? null,
            null,
            $request->user()?->id,
        );

        return response()->json($payload);
    }
}
