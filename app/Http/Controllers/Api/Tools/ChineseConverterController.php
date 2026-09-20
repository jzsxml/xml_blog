<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\ChineseConverterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ChineseConverterController extends Controller
{
    /**
     * 简繁转换。
     *
     * POST /api/tools/chinese-convert
     * { text, strategy }
     */
    public function __invoke(Request $request, ChineseConverterService $converter): JsonResponse
    {
        $strategies = array_keys(ChineseConverterService::REVERSE_MAP);

        $data = $request->validate([
            'text' => ['required', 'string', 'max:'.ChineseConverterService::MAX_LENGTH],
            'strategy' => ['nullable', 'string', Rule::in($strategies)],
        ], [], [
            'text' => '转换内容',
            'strategy' => '转换策略',
        ]);

        try {
            $result = $converter->convert($data['text'], $data['strategy'] ?? 'S2T');
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['text' => $exception->getMessage()]);
        }

        return response()->json($result);
    }
}
