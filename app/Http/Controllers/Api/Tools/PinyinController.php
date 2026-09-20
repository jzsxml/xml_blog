<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\PinyinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PinyinController extends Controller
{
    /**
     * 汉字转拼音。
     *
     * POST /api/tools/pinyin
     * { text, mode, tone, separator, uppercase, capitalize }
     */
    public function __invoke(Request $request, PinyinService $pinyin): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:'.PinyinService::MAX_LENGTH],
            'mode' => ['nullable', 'string', Rule::in(PinyinService::MODES)],
            'tone' => ['nullable', 'string', Rule::in(PinyinService::TONES)],
            'separator' => ['nullable', 'string', Rule::in([...PinyinService::SEPARATORS, ...array_keys(PinyinService::SEPARATOR_ALIASES)])],
            'uppercase' => ['nullable', 'boolean'],
            'capitalize' => ['nullable', 'boolean'],
        ], [], [
            'text' => '转换内容',
            'mode' => '转换模式',
            'tone' => '声调风格',
            'separator' => '分隔符',
        ]);

        try {
            $result = $pinyin->convert(
                $data['text'],
                $data['mode'] ?? 'sentence',
                $data['tone'] ?? 'symbol',
                $data['separator'] ?? null,
                (bool) ($data['uppercase'] ?? false),
                (bool) ($data['capitalize'] ?? false),
            );
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['text' => $exception->getMessage()]);
        }

        return response()->json($result);
    }
}
