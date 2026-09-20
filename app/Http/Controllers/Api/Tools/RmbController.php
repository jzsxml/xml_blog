<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\RmbService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class RmbController extends Controller
{
    /**
     * 人民币金额大小写转换。
     *
     * POST /api/tools/rmb
     * { text, direction: to-upper | to-number }
     */
    public function __invoke(Request $request, RmbService $rmb): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:200'],
            'direction' => ['nullable', 'string', Rule::in(['to-upper', 'to-number'])],
        ], [], [
            'text' => '金额内容',
            'direction' => '转换方向',
        ]);

        $direction = $data['direction'] ?? 'to-upper';

        try {
            $result = $direction === 'to-number'
                ? $rmb->toNumber($data['text'])
                : $rmb->toUpper($data['text']);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['text' => $exception->getMessage()]);
        }

        return response()->json(['direction' => $direction, ...$result]);
    }
}
