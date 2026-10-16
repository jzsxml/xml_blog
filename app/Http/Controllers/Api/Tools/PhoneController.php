<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\PhoneLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PhoneController extends Controller
{
    /**
     * 手机号码归属地查询。
     *
     * POST /api/tools/phone
     * { phone: string }
     *
     * 号段命中与否都会返回 200（未收录在 found 里体现），只有格式非法才是 422。
     */
    public function __invoke(Request $request, PhoneLocationService $lookup): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:'.PhoneLocationService::MAX_INPUT_LENGTH],
        ], [], ['phone' => '手机号码']);

        try {
            $result = $lookup->lookup($data['phone']);
        } catch (InvalidArgumentException $exception) {
            ToolRecord::log('phone', (string) $request->ip(), $data['phone'], null, null, $exception->getMessage(), $request->user()?->id);

            throw ValidationException::withMessages(['phone' => $exception->getMessage()]);
        }

        $payload = [
            'database' => $lookup->databaseInfo(),
            ...$result,
        ];

        // 记录本次查询（含完整返回结果），供前台「最近查询」回放与后台查看
        ToolRecord::log(
            'phone',
            (string) $request->ip(),
            $result['phone'],
            $payload,
            $result['region_text'] ?? null,
            null,
            $request->user()?->id,
        );

        return response()->json($payload);
    }
}
