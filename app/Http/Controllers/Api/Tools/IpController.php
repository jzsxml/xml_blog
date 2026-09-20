<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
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
            throw ValidationException::withMessages(['ip' => $exception->getMessage()]);
        }

        return response()->json([
            'queried_self' => $isSelf,
            'database' => $lookup->databaseInfo(),
            ...$result,
        ]);
    }
}
