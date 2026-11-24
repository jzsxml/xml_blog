<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ResourceUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * 资源文件分片上传接口（后台）。
 *
 * 四个动作：init（拿上传号与分片大小）→ chunk（逐片提交）→ complete（合并校验）→ destroy（取消）。
 * 全部为 JSON：分片请求本身就是 fetch + FormData，不需要页面跳转。
 */
class ResourceUploadController extends Controller
{
    public function __construct(protected ResourceUploadService $uploads)
    {
    }

    /**
     * 初始化上传：先按文件名与大小做一次前置校验。
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'filename' => ['required', 'string', 'max:180'],
            'size' => ['required', 'integer', 'min:1'],
        ], [
            'filename.required' => '缺少文件名。',
            'size.required' => '缺少文件大小。',
        ], [
            'filename' => '文件名',
            'size' => '文件大小',
        ]);

        try {
            $start = $this->uploads->start(
                (string) $data['filename'],
                (int) $data['size'],
                $request->user()?->id,
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($start);
    }

    /**
     * 上传单个分片。
     */
    public function chunk(Request $request, string $upload): JsonResponse
    {
        $maxKb = (int) ceil($this->uploads->chunkBytes() / 1024) + 64;

        $data = $request->validate([
            'index' => ['required', 'integer', 'min:0', 'max:100000'],
            'chunk' => ['required', 'file', 'max:'.$maxKb],
        ], [
            'chunk.required' => '分片内容为空。',
            'chunk.max' => '分片体积超过服务端限制。',
        ], [
            'index' => '分片序号',
            'chunk' => '分片',
        ]);

        try {
            $this->uploads->chunk($upload, (int) $data['index'], $request->file('chunk'), $request->user()?->id);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * 合并分片并返回文件信息。
     */
    public function complete(Request $request, string $upload): JsonResponse
    {
        $data = $request->validate([
            'chunks' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ], [], ['chunks' => '分片数量']);

        try {
            $meta = $this->uploads->finish(
                $upload,
                isset($data['chunks']) ? (int) $data['chunks'] : null,
                $request->user()?->id,
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($meta);
    }

    /**
     * 取消上传，清掉已上传的分片。
     */
    public function destroy(Request $request, string $upload): JsonResponse
    {
        $this->uploads->abort($upload, $request->user()?->id);

        return response()->json(['ok' => true]);
    }
}
