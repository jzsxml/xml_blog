<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\ImageToolService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * 图片处理接口：压缩优化、裁剪、水印。
 *
 * 请求为 multipart/form-data（含文件），响应直接是处理后的图片二进制，
 * 体积对比等统计信息放在 X-Image-Stats 响应头里（ASCII，避免头编码问题）。
 * 处理结果写在临时目录，响应发送完毕后立即删除，不在服务器上留成品文件。
 */
class ImageController extends Controller
{
    /**
     * POST /api/tools/image
     */
    public function __invoke(Request $request, ImageToolService $images): BinaryFileResponse
    {
        $maxKb = max(512, (int) config('image_tools.max_kb'));

        $validator = Validator::make($request->all(), [
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp,avif', 'max:'.$maxKb],
            'format' => ['nullable', Rule::in(array_keys(ImageToolService::FORMATS))],
            'quality' => ['nullable', 'integer', 'min:'.(int) config('image_tools.quality.min', 20), 'max:'.(int) config('image_tools.quality.max', 100)],
            'max_width' => ['nullable', 'integer', 'min:16', 'max:12000'],
            'max_height' => ['nullable', 'integer', 'min:16', 'max:12000'],
            'crop' => ['nullable', 'boolean'],
            'crop_width' => ['nullable', 'integer', 'min:8', 'max:12000'],
            'crop_height' => ['nullable', 'integer', 'min:8', 'max:12000'],
            'crop_mode' => ['nullable', Rule::in(['cover', 'contain', 'stretch'])],
            'crop_position' => ['nullable', Rule::in(array_keys(ImageToolService::POSITIONS))],
            'watermark' => ['nullable', 'boolean'],
            'watermark_type' => ['nullable', Rule::in(['text', 'image'])],
            'watermark_text' => ['nullable', 'string', 'max:120'],
            'watermark_image' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:'.$maxKb],
            'watermark_size' => ['nullable', 'integer', 'min:1', 'max:30'],
            'watermark_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'watermark_opacity' => ['nullable', 'integer', 'min:5', 'max:100'],
            'watermark_position' => ['nullable', Rule::in(array_keys(ImageToolService::POSITIONS))],
            'watermark_margin' => ['nullable', 'integer', 'min:0', 'max:500'],
            'watermark_scale' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'image.required' => '请先选择需要处理的图片。',
            'image.mimes' => '只支持 JPG、PNG、WebP、GIF、BMP、AVIF 格式的图片。',
            'image.max' => '图片体积过大，单张上限约 '.round($maxKb / 1024).' MB。',
            'watermark_image.mimes' => '水印图片建议使用透明 PNG，支持 PNG / JPG / WebP / GIF。',
        ], [
            'image' => '图片',
            'watermark_image' => '水印图片',
        ]);

        if ($validator->fails()) {
            $this->recordFailure($request, null, $validator->errors()->first());

            throw new ValidationException($validator);
        }

        $options = [
            'format' => (string) $request->input('format', 'auto'),
            'quality' => $request->input('quality'),
            'max_width' => $request->input('max_width'),
            'max_height' => $request->input('max_height'),
            'crop' => $request->boolean('crop'),
            'crop_width' => $request->input('crop_width'),
            'crop_height' => $request->input('crop_height'),
            'crop_mode' => (string) $request->input('crop_mode', 'cover'),
            'crop_position' => (string) $request->input('crop_position', 'center'),
            'watermark' => $request->boolean('watermark'),
            'watermark_type' => (string) $request->input('watermark_type', 'text'),
            'watermark_text' => (string) $request->input('watermark_text', ''),
            'watermark_image' => $request->file('watermark_image'),
            'watermark_size' => $request->input('watermark_size', 4),
            'watermark_color' => (string) $request->input('watermark_color', '#ffffff'),
            'watermark_opacity' => $request->input('watermark_opacity', 70),
            'watermark_position' => (string) $request->input('watermark_position', 'bottom-right'),
            'watermark_margin' => $request->input('watermark_margin', 24),
            'watermark_scale' => $request->input('watermark_scale', 20),
        ];

        $originalName = (string) $request->file('image')?->getClientOriginalName();

        try {
            $result = $images->process($request->file('image'), $options);
        } catch (Throwable $exception) {
            $this->recordFailure($request, $originalName, $exception->getMessage());

            throw ValidationException::withMessages(['image' => $exception->getMessage()]);
        }

        $this->recordSuccess($request, $result);

        return response()
            ->download($result['path'], $result['filename'], [
                'X-Image-Stats' => $this->stats($result),
                'Cache-Control' => 'no-store',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * 统计信息：保持 ASCII，避免响应头出现非 ASCII 字符。
     *
     * @param  array<string, mixed>  $result
     */
    protected function stats(array $result): string
    {
        $originalBytes = (int) ($result['original']['bytes'] ?? 0);
        $bytes = (int) ($result['bytes'] ?? 0);

        $saved = $originalBytes > 0 && $bytes > 0
            ? round((1 - $bytes / $originalBytes) * 100, 1)
            : 0.0;

        return (string) json_encode([
            'filename' => rawurlencode((string) $result['filename']),
            'mime' => $result['mime'],
            'engine' => $result['engine'],
            'operations' => $result['operations'],
            'format' => $result['format'],
            'original' => [
                'bytes' => $originalBytes,
                'width' => (int) ($result['original']['width'] ?? 0),
                'height' => (int) ($result['original']['height'] ?? 0),
            ],
            'output' => [
                'bytes' => $bytes,
                'width' => (int) $result['width'],
                'height' => (int) $result['height'],
            ],
            'saved_percent' => $saved,
        ], JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    protected function recordSuccess(Request $request, array $result): void
    {
        $operations = $this->operationLabels((array) $result['operations']);

        ToolRecord::log(
            tool: 'image',
            ip: (string) $request->ip(),
            input: (string) ($result['original']['name'] ?? '图片'),
            result: [
                'operations' => $operations,
                'operations_label' => implode(' + ', $operations),
                'format_label' => strtoupper((string) $result['format']),
                'engine' => $result['engine'] === 'gd+cli' ? 'GD 重编码 + 命令行优化' : 'GD 重编码',
                'original' => $result['original'],
                'output' => [
                    'bytes' => $result['bytes'],
                    'width' => $result['width'],
                    'height' => $result['height'],
                ],
                'saved_percent' => $this->savedPercent($result),
                'filename' => $result['filename'],
            ],
            title: $operations === [] ? '图片处理' : implode(' + ', $operations),
            message: sprintf(
                '%d×%d → %d×%d · %s → %s',
                (int) ($result['original']['width'] ?? 0),
                (int) ($result['original']['height'] ?? 0),
                (int) $result['width'],
                (int) $result['height'],
                $this->humanSize((int) ($result['original']['bytes'] ?? 0)),
                $this->humanSize((int) $result['bytes']),
            ),
            userId: $request->user()?->id,
        );
    }

    protected function recordFailure(Request $request, ?string $input, string $message): void
    {
        ToolRecord::log(
            tool: 'image',
            ip: (string) $request->ip(),
            input: $input === null || $input === '' ? '图片' : $input,
            result: null,
            title: '图片处理失败',
            message: $message,
            userId: $request->user()?->id,
        );
    }

    /**
     * @param  array<int, mixed>  $operations
     * @return array<int, string>
     */
    protected function operationLabels(array $operations): array
    {
        $labels = [
            'compress' => '压缩优化',
            'crop' => '裁剪',
            'resize' => '缩放',
            'text-watermark' => '文字水印',
            'image-watermark' => '图片水印',
            'static-frame' => '取首帧',
        ];

        $result = [];

        foreach ($operations as $operation) {
            if (isset($labels[$operation]) && ! in_array($labels[$operation], $result, true)) {
                $result[] = $labels[$operation];
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $result
     */
    protected function savedPercent(array $result): float
    {
        $originalBytes = (int) ($result['original']['bytes'] ?? 0);

        if ($originalBytes <= 0 || (int) $result['bytes'] <= 0) {
            return 0.0;
        }

        return round((1 - (int) $result['bytes'] / $originalBytes) * 100, 1);
    }

    protected function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2).' MB';
        }

        return round($bytes / 1024, 1).' KB';
    }
}
