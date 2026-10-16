<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\ChinaIdCardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class IdCardController extends Controller
{
    /**
     * 身份证归属地解析。
     *
     * POST /api/tools/id-card
     * { id: string }
     *
     * 返回结果里只有脱敏号码（前 6 位 + 后 4 位），原始号码既不回传也不落库。
     */
    public function __invoke(Request $request, ChinaIdCardService $service): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'string', 'max:'.ChinaIdCardService::MAX_INPUT_LENGTH],
        ], [], ['id' => '身份证号码']);

        try {
            $result = $service->parse($data['id']);
        } catch (InvalidArgumentException $exception) {
            // 失败也留一条记录（输入同样脱敏），便于后台排查异常号码
            ToolRecord::log(
                'id-card',
                (string) $request->ip(),
                $service->maskId($data['id']),
                null,
                null,
                $exception->getMessage(),
                $request->user()?->id,
            );

            throw ValidationException::withMessages(['id' => $exception->getMessage()]);
        }

        $payload = [
            'database' => $service->databaseInfo(),
            ...$result,
        ];

        // 记录里只存脱敏号码：既能回放当时的解析结果，又不在库里留下完整身份证号
        ToolRecord::log(
            'id-card',
            (string) $request->ip(),
            $result['id_masked'],
            $payload,
            $result['region_text'] ?? $result['code'],
            null,
            $request->user()?->id,
        );

        return response()->json($payload);
    }
}
