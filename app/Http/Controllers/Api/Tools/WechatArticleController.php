<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\WechatArticleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WechatArticleController extends Controller
{
    /**
     * 公众号文章转 Word。
     *
     * POST /api/tools/wechat-article
     * { url: "https://mp.weixin.qq.com/s/xxxx" }  // 也可以整段分享文案
     *
     * 成功时直接返回 docx 文件流，标题与统计放在 X-Wechat-* 响应头；
     * 失败时返回 422 JSON，由前端统一提示。
     */
    public function __invoke(Request $request, WechatArticleService $service): BinaryFileResponse|JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'string', 'max:2000'],
        ], [
            'url.required' => '请粘贴公众号文章链接。',
        ], [
            'url' => '文章链接',
        ]);

        $ip = (string) $request->ip();

        try {
            $result = $service->convert((string) $data['url']);
        } catch (RuntimeException $exception) {
            ToolRecord::log('wechat', $ip, (string) $data['url'], null, null, $exception->getMessage(), $request->user()?->id);

            throw ValidationException::withMessages(['url' => $exception->getMessage()]);
        }

        ToolRecord::log(
            'wechat',
            $ip,
            $result['source_url'],
            [
                'title' => $result['title'],
                'author' => $result['author'],
                'images' => $result['images'],
                'chars' => $result['chars'],
                'size' => $result['size'],
            ],
            $result['title'],
            null,
            $request->user()?->id,
        );

        // 请求中断等异常情况下的残留文件，顺带清一次
        $service->cleanStaleFiles();

        return response()->download($result['path'], $result['name'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'X-Wechat-Stats' => json_encode([
                'title' => rawurlencode($result['title']),
                'filename' => rawurlencode($result['name']),
                'author' => rawurlencode($result['author']),
                'published_at' => $result['published_at'],
                'images' => $result['images'],
                'chars' => $result['chars'],
                'size' => $result['size'],
            ], JSON_UNESCAPED_UNICODE),
        ])->deleteFileAfterSend(true);
    }
}
