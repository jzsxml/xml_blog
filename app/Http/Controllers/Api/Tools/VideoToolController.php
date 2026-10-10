<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\VideoToolService;
use App\Services\VideoUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * 视频处理接口：转码 / 截图 / 合并 / 水印 / 提取音频（外加读取视频信息）。
 *
 * 请求为 multipart/form-data，用 action 区分功能；处理结果直接以文件下发
 * （批量截图返回 ZIP），时长、分辨率等信息放在 X-Video-Stats 响应头。
 * 中间文件写在 storage/app/private/video-tools 下，响应发送完毕后整目录删除。
 */
class VideoToolController extends Controller
{
    protected const ACTIONS = [
        'info' => '读取视频信息',
        'transcode' => '视频转码',
        'screenshot' => '视频截图',
        'merge' => '视频合并',
        'watermark' => '视频水印',
        'audio' => '提取音频',
    ];

    /**
     * 本次请求用到的分片上传号：处理结束后连同任务目录一起删除。
     *
     * @var array<int, string>
     */
    protected array $uploadTokens = [];

    /**
     * 允许上传的扩展名（真实校验交给 ffprobe，这里只为给出更友好的提示）。
     * 公开给分片上传接口复用，避免上传通过、处理时才报错。
     */
    public const EXTENSIONS = [
        'mp4', 'mov', 'm4v', 'mkv', 'avi', 'webm', 'flv', 'wmv', '3gp', 'ts', 'mpg', 'mpeg', 'vob', 'rmvb',
        'mp3', 'wav', 'aac', 'm4a', 'flac', 'ogg', 'wma',
    ];

    /**
     * POST /api/tools/video-process
     */
    public function __invoke(Request $request, VideoToolService $videos, VideoUploadService $uploads): BinaryFileResponse|JsonResponse
    {
        if ((int) $request->header('CONTENT_LENGTH') > 0 && $request->files->count() === 0 && $request->all() === []) {
            throw ValidationException::withMessages([
                'file' => sprintf(
                    '上传内容超过服务器限制（post_max_size = %s）。视频文件通常较大，请提高 php.ini 中的 post_max_size 与 upload_max_filesize，或先压缩视频再上传。',
                    (string) ini_get('post_max_size'),
                ),
            ]);
        }

        $action = (string) $request->input('action', '');

        if (! array_key_exists($action, self::ACTIONS)) {
            throw ValidationException::withMessages(['action' => '未知的操作类型，请刷新页面后重试。']);
        }

        $validator = Validator::make($request->all(), $this->rules($action), $this->messages(), $this->attributes());

        if ($validator->fails()) {
            $this->recordFailure($request, $action, null, (string) $validator->errors()->first());

            throw new ValidationException($validator);
        }

        try {
            $source = $action === 'merge' ? null : $this->sourceFile($request, $uploads);
            $sources = $action === 'merge' ? $this->files($request, $uploads) : [];

            $this->guardExtensions($source, $sources, $request);

            if ($action === 'info') {
                $result = $videos->info($source);
            } else {
                $result = match ($action) {
                    'transcode' => $videos->transcode($source, $request->all()),
                    'screenshot' => $videos->screenshot($source, $request->all()),
                    'merge' => $videos->merge($sources, $request->all()),
                    'watermark' => $videos->watermark($source, $this->watermarkOptions($request)),
                    'audio' => $videos->audio($source, $request->all()),
                };
            }
        } catch (ValidationException $exception) {
            $videos->cleanupAll();

            $this->recordFailure($request, $action, $this->sourceName($request), $exception->getMessage());

            throw $exception;
        } catch (Throwable $exception) {
            $videos->cleanupAll();

            $this->recordFailure($request, $action, $this->sourceName($request), $exception->getMessage());

            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        // 处理结果发送完毕后再清理：任务目录 + 分片上传留下的临时文件
        app()->terminating(function () use ($videos, $uploads) {
            $videos->cleanupAll();

            foreach ($this->uploadTokens as $token) {
                $uploads->forget($token);
            }
        });

        if ($action === 'info') {
            return response()->json([
                'meta' => $result['meta'],
                'filename' => $result['filename'],
            ]);
        }

        $this->recordSuccess($request, $action, $result);

        return response()
            ->download($result['path'], $result['filename'], [
                'X-Video-Stats' => $this->stats($action, $result),
                'Cache-Control' => 'no-store',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(string $action): array
    {
        $maxKb = max(1024, (int) config('video_tools.max_kb'));
        $maxFiles = max(2, (int) config('video_tools.max_files'));

        // 文件有两种来源：直传（file）或先分片上传拿到 upload_token，二者取其一
        $single = [
            'file' => ['nullable', 'file', 'max:'.$maxKb],
            'upload_token' => ['nullable', 'string', 'max:64'],
        ];

        $quality = ['nullable', Rule::in(array_keys(['high' => 1, 'medium' => 1, 'low' => 1]))];

        return match ($action) {
            'info' => $single,
            'transcode' => $single + [
                'format' => ['nullable', Rule::in(array_keys(VideoToolService::VIDEO_FORMATS))],
                'resolution' => ['nullable', Rule::in(array_keys(VideoToolService::RESOLUTIONS))],
                'quality' => $quality,
                'start' => ['nullable', 'numeric', 'min:0', 'max:86400'],
                'duration' => ['nullable', 'numeric', 'min:0', 'max:86400'],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            'screenshot' => $single + [
                'mode' => ['nullable', Rule::in(['single', 'interval'])],
                'time' => ['nullable', 'numeric', 'min:0', 'max:86400'],
                'interval' => ['nullable', 'numeric', 'min:0.5', 'max:600'],
                'width' => ['nullable', 'integer', 'min:0', 'max:4096'],
                'image_format' => ['nullable', Rule::in(['jpg', 'png'])],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            'merge' => [
                'files' => ['nullable', 'array', 'min:2', 'max:'.$maxFiles],
                'files.*' => ['required', 'file', 'max:'.$maxKb],
                'upload_tokens' => ['nullable', 'array', 'min:2', 'max:'.$maxFiles],
                'upload_tokens.*' => ['required', 'string', 'max:64'],
                'mode' => ['nullable', Rule::in(['copy', 'unify'])],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            'watermark' => $single + [
                'type' => ['nullable', Rule::in(['text', 'image'])],
                'image' => ['nullable', 'file', 'max:'.$maxKb],
                'text' => ['nullable', 'string', 'max:100'],
                'size' => ['nullable', 'integer', 'min:0', 'max:400'],
                'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'opacity' => ['nullable', 'integer', 'min:5', 'max:100'],
                'position' => ['nullable', Rule::in(array_keys(VideoToolService::POSITIONS))],
                'margin' => ['nullable', 'integer', 'min:0', 'max:400'],
                'scale' => ['nullable', 'integer', 'min:1', 'max:100'],
                'quality' => $quality,
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            'audio' => $single + [
                'format' => ['nullable', Rule::in(array_keys(VideoToolService::AUDIO_FORMATS))],
                'bitrate' => ['nullable', 'integer', 'min:32', 'max:320'],
                'start' => ['nullable', 'numeric', 'min:0', 'max:86400'],
                'duration' => ['nullable', 'numeric', 'min:0', 'max:86400'],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            default => $single,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        $maxKb = max(1024, (int) config('video_tools.max_kb'));

        return [
            'file.required' => '请先选择需要处理的视频文件。',
            'file.max' => '文件体积过大，单个上限约 '.round($maxKb / 1024).' MB（也受 php.ini 限制）。',
            'files.required' => '请至少选择 2 个视频文件。',
            'files.min' => '请至少选择 2 个视频文件。',
            'files.max' => '一次最多合并 '.max(2, (int) config('video_tools.max_files')).' 个视频。',
            'text.required' => '请填写水印文字。',
            'image.required' => '请上传水印图片。',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function attributes(): array
    {
        return [
            'file' => '视频文件',
            'files' => '文件列表',
            'image' => '水印图片',
            'text' => '水印文字',
            'time' => '截图时间',
            'interval' => '截图间隔',
            'start' => '开始时间',
            'duration' => '截取时长',
            'filename' => '输出文件名',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function watermarkOptions(Request $request): array
    {
        return [
            'type' => (string) $request->input('type', 'image'),
            'image' => $request->file('image'),
            'text' => (string) $request->input('text', ''),
            'size' => $request->input('size', 0),
            'color' => (string) $request->input('color', '#ffffff'),
            'opacity' => $request->input('opacity', 70),
            'position' => (string) $request->input('position', 'bottom-right'),
            'margin' => $request->input('margin', 20),
            'scale' => $request->input('scale', 20),
            'quality' => (string) $request->input('quality', 'medium'),
            'filename' => $request->input('filename'),
        ];
    }

    /**
     * 取出待处理的单个文件。
     *
     * 优先用请求里的直传文件；带 upload_token 时换成等价的 UploadedFile，
     * 于是分片上传与直传在下游看起来完全一样。
     */
    protected function sourceFile(Request $request, VideoUploadService $uploads): UploadedFile
    {
        $file = $request->file('file');

        if ($file instanceof UploadedFile) {
            return $file;
        }

        $token = trim((string) $request->input('upload_token', ''));
        $resolved = $token === '' ? null : $uploads->toUploadedFile($token);

        if (! $resolved instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'file' => $token === ''
                    ? '请先选择需要处理的视频文件。'
                    : '分片上传的内容已失效（可能超时被清理），请重新选择文件。',
            ]);
        }

        $this->uploadTokens[] = $token;

        return $resolved;
    }

    /**
     * 取出待合并的多个文件，同样兼容直传与分片上传。
     *
     * @return array<int, UploadedFile>
     */
    protected function files(Request $request, VideoUploadService $uploads): array
    {
        $files = $request->file('files');

        if (is_array($files) && $files !== []) {
            return array_values(array_filter($files));
        }

        $resolved = [];

        foreach (array_filter((array) $request->input('upload_tokens', [])) as $token) {
            $file = $uploads->toUploadedFile((string) $token);

            if (! $file instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'files' => '部分文件的分片上传已失效（可能超时被清理），请重新选择。',
                ]);
            }

            $this->uploadTokens[] = (string) $token;
            $resolved[] = $file;
        }

        return $resolved;
    }

    /**
     * 扩展名白名单校验（真实格式仍以 ffprobe 判定）。
     *
     * @param  array<int, UploadedFile>  $sources
     */
    protected function guardExtensions(?UploadedFile $source, array $sources, Request $request): void
    {
        $files = $sources !== [] ? $sources : array_filter([$source]);

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $this->guardExtension($file->getClientOriginalExtension());
            }
        }

        // 水印图片是图片而不是音视频，单独校验
        $image = $request->file('image');

        if ($image instanceof UploadedFile) {
            $extension = strtolower((string) $image->getClientOriginalExtension());

            if ($extension !== '' && ! in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp'], true)) {
                throw ValidationException::withMessages([
                    'image' => '水印图片只支持 PNG / JPG / WebP / GIF / BMP（推荐透明 PNG）。',
                ]);
            }
        }
    }

    protected function sourceName(Request $request): string
    {
        $file = $request->file('file');

        if ($file instanceof UploadedFile) {
            return (string) $file->getClientOriginalName();
        }

        $tokens = array_filter((array) $request->input('upload_tokens', []));

        if ($tokens !== []) {
            return count($tokens).' 个文件（分片上传）';
        }

        // 分片上传时客户端会把原始文件名一起提交，取不到就退化成通用描述
        $name = trim((string) $request->input('filename', ''));

        return $name !== '' ? $name : '分片上传文件';
    }

    protected function guardExtension(?string $extension): void
    {
        $extension = strtolower((string) $extension);

        if ($extension !== '' && ! in_array($extension, self::EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'file' => '不支持的文件格式（.'.$extension.'），请上传常见的视频或音频文件。',
            ]);
        }
    }

    /**
     * 统计信息（ASCII，避免响应头出现非 ASCII 字符）。
     *
     * @param  array<string, mixed>  $result
     */
    protected function stats(string $action, array $result): string
    {
        $meta = (array) ($result['meta'] ?? []);

        return (string) json_encode([
            'action' => $action,
            'action_label' => self::ACTIONS[$action],
            'filename' => rawurlencode((string) $result['filename']),
            'mime' => (string) $result['mime'],
            'bytes' => (int) ($result['bytes'] ?? 0),
            'duration_text' => (string) ($meta['duration_text'] ?? ''),
            'resolution' => (string) ($meta['resolution'] ?? ''),
            'video_codec' => (string) ($meta['video_codec'] ?? ''),
            'shots' => (int) ($result['shots'] ?? 0),
            'sources' => (int) ($result['sources'] ?? 0),
            'unified' => (bool) ($result['unified'] ?? false),
            'watermark_type' => (string) ($result['watermark_type'] ?? ''),
            'format_label' => (string) ($result['format_label'] ?? ''),
        ], JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    protected function recordSuccess(Request $request, string $action, array $result): void
    {
        $meta = (array) ($result['meta'] ?? []);
        $size = $this->humanSize((int) ($result['bytes'] ?? 0));
        $detail = array_filter([
            '时长' => (string) ($meta['duration_text'] ?? ''),
            '分辨率' => (string) ($meta['resolution'] ?? ''),
            '编码' => (string) ($meta['video_codec'] ?? ''),
            '截图' => isset($result['shots']) ? (int) $result['shots'].' 张' : null,
            '来源' => isset($result['sources']) ? (int) $result['sources'].' 个视频' : null,
            '水印' => ($result['watermark_type'] ?? '') === 'text' ? '文字水印' : (($result['watermark_type'] ?? '') === 'image' ? '图片水印' : null),
            '音频格式' => (string) ($result['format_label'] ?? ''),
        ], fn ($value) => $value !== null && $value !== '');

        ToolRecord::log(
            tool: 'video-process',
            ip: (string) $request->ip(),
            input: $this->sourceName($request) ?: '视频',
            result: [
                'action' => $action,
                'action_label' => self::ACTIONS[$action],
                'filename' => $result['filename'],
                'bytes' => (int) ($result['bytes'] ?? 0),
                'size_text' => $size,
                'duration_text' => (string) ($meta['duration_text'] ?? ''),
                'detail' => $detail,
            ],
            title: self::ACTIONS[$action],
            message: trim(($meta['duration_text'] ?? '').' · '.$size, ' ·'),
            userId: $request->user()?->id,
        );
    }

    protected function recordFailure(Request $request, string $action, ?string $input, string $message): void
    {
        ToolRecord::log(
            tool: 'video-process',
            ip: (string) $request->ip(),
            input: $input === null || $input === '' ? '视频' : $input,
            result: null,
            title: (self::ACTIONS[$action] ?? '视频处理').'失败',
            message: $message,
            userId: $request->user()?->id,
        );
    }

    protected function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2).' MB';
        }

        return round(max(1, $bytes) / 1024, 1).' KB';
    }
}
