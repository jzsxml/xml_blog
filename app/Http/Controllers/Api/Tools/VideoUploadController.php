<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Services\VideoUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * 视频分片上传接口：一个入口按 action 分四步。
 *
 *   start  提交文件名与总大小 → 拿到上传号与单片大小
 *   chunk  逐片上传（index 从 0 开始，单片建议 2 MB）
 *   finish 通知服务端按序合并 → 返回可直接用于处理请求的上传号
 *   abort  中途放弃 → 删除已上传的分片
 *
 * 处理接口（/api/tools/video-process）收到 upload_token 后会把它换成等价的
 * UploadedFile，因此处理逻辑一行都不用改。
 */
class VideoUploadController extends Controller
{
    public function __invoke(Request $request, VideoUploadService $uploads): JsonResponse
    {
        $action = (string) $request->input('action', '');

        try {
            $payload = match ($action) {
                'start' => $this->start($request, $uploads),
                'chunk' => $this->chunk($request, $uploads),
                'finish' => $this->finish($request, $uploads),
                'abort' => $this->abort($request, $uploads),
                default => throw new RuntimeException('未知的上传操作，请刷新页面后重试。'),
            };
        } catch (Throwable $error) {
            if ($error instanceof ValidationException) {
                throw $error;
            }

            throw ValidationException::withMessages(['file' => $error->getMessage()]);
        }

        return response()->json($payload);
    }

    /**
     * @return array<string, mixed>
     */
    protected function start(Request $request, VideoUploadService $uploads): array
    {
        $data = $request->validate([
            'filename' => ['required', 'string', 'max:180'],
            'size' => ['required', 'integer', 'min:1'],
        ], [], [
            'filename' => '文件名',
            'size' => '文件大小',
        ]);

        // 扩展名与处理接口共用同一份白名单，避免上传通过、处理时才报错
        return $uploads->start($data['filename'], (int) $data['size'], VideoToolController::EXTENSIONS);
    }

    /**
     * @return array<string, mixed>
     */
    protected function chunk(Request $request, VideoUploadService $uploads): array
    {
        $request->validate([
            'upload_id' => ['required', 'string'],
            'index' => ['required', 'integer', 'min:0'],
            'chunk' => ['required', 'file'],
        ], [], [
            'chunk' => '分片',
        ]);

        $chunk = $request->file('chunk');
        $contents = (string) file_get_contents((string) $chunk?->getRealPath());

        $uploads->chunk((string) $request->input('upload_id'), (int) $request->input('index'), $contents);

        return ['ok' => true];
    }

    /**
     * @return array<string, mixed>
     */
    protected function finish(Request $request, VideoUploadService $uploads): array
    {
        $data = $request->validate([
            'upload_id' => ['required', 'string'],
            'chunks' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $token = $uploads->finish(
            (string) $data['upload_id'],
            isset($data['chunks']) ? (int) $data['chunks'] : null,
        );

        return ['token' => $token];
    }

    /**
     * @return array<string, mixed>
     */
    protected function abort(Request $request, VideoUploadService $uploads): array
    {
        $request->validate(['upload_id' => ['required', 'string']]);

        $uploads->abort((string) $request->input('upload_id'));

        return ['ok' => true];
    }
}
