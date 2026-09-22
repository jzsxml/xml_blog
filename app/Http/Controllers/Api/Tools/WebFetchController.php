<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\WebFetchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WebFetchController extends Controller
{
    /**
     * 网页源代码查看 / 模拟爬虫访问。
     *
     * POST /api/tools/web-fetch
     * {
     *   url: string,
     *   method?: GET|HEAD,
     *   user_agent_preset?: string,
     *   user_agent?: string,
     *   headers?: string,          // 每行一个 “名称: 值”
     *   follow_redirects?: bool,
     *   timeout?: int
     * }
     */
    public function __invoke(Request $request, WebFetchService $fetcher): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
            'method' => ['nullable', 'string', 'in:GET,HEAD,get,head'],
            'user_agent_preset' => ['nullable', 'string', 'max:32'],
            'user_agent' => ['nullable', 'string', 'max:500'],
            'headers' => ['nullable', 'string', 'max:4000'],
            'follow_redirects' => ['nullable', 'boolean'],
            'timeout' => ['nullable', 'integer', 'min:3', 'max:60'],
        ], [], [
            'url' => '网址',
            'method' => '请求方法',
            'user_agent' => 'User-Agent',
            'headers' => '自定义请求头',
        ]);

        $options = [
            'method' => strtoupper((string) ($data['method'] ?? 'GET')),
            'user_agent_preset' => (string) ($data['user_agent_preset'] ?? 'browser'),
            'user_agent' => (string) ($data['user_agent'] ?? ''),
            'headers' => (string) ($data['headers'] ?? ''),
            'follow_redirects' => (bool) ($data['follow_redirects'] ?? true),
            'timeout' => (int) ($data['timeout'] ?? config('tool_fetch.timeout', 15)),
        ];

        try {
            $payload = $fetcher->fetch((string) $data['url'], $options);
        } catch (InvalidArgumentException $exception) {
            ToolRecord::log(
                'web-fetch',
                (string) $request->ip(),
                (string) $data['url'],
                null,
                null,
                $exception->getMessage(),
                $request->user()?->id,
            );

            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }

        // 工具记录里不保存源码正文（可能很大），只留下元信息与请求参数，前台可用它一键重抓
        $recorded = $payload;
        unset($recorded['response']['body']);

        ToolRecord::log(
            'web-fetch',
            (string) $request->ip(),
            (string) $payload['url'],
            $recorded,
            $payload['response']['title'] ?? $payload['url'],
            null,
            $request->user()?->id,
        );

        return response()->json($payload);
    }
}
