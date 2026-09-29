<?php

namespace App\Http\Controllers\Api\Tools;

use App\Http\Controllers\Controller;
use App\Models\ToolRecord;
use App\Services\PdfToolService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

/**
 * PDF 工具接口：合并 / 拆分 / 水印 / 加密 / 转 PDF。
 *
 * 请求为 multipart/form-data，用 action 区分功能；响应直接是处理后的 PDF（或多文件时的 ZIP），
 * 页数、体积等统计放在 X-Pdf-Stats 响应头（ASCII）。文件只写在临时目录，发送完毕后立即删除。
 */
class PdfController extends Controller
{
    protected const ACTIONS = [
        'merge' => '合并 PDF',
        'split' => '拆分 PDF',
        'watermark' => '添加水印',
        'encrypt' => '加密 PDF',
        'convert' => '转成 PDF',
    ];

    /**
     * POST /api/tools/pdf
     */
    public function __invoke(Request $request, PdfToolService $pdf): BinaryFileResponse
    {
        // 请求体超过 php.ini 的 post_max_size 时 PHP 会直接丢弃，表现为「什么都没收到」
        if ((int) $request->header('CONTENT_LENGTH') > 0 && $request->files->count() === 0 && $request->all() === []) {
            throw ValidationException::withMessages([
                'files' => sprintf(
                    '上传内容超过服务器限制（post_max_size = %s），请减小文件体积或提高 php.ini 中的 post_max_size / upload_max_filesize。',
                    (string) ini_get('post_max_size'),
                ),
            ]);
        }

        $action = (string) $request->input('action', '');

        if (! array_key_exists($action, self::ACTIONS)) {
            throw ValidationException::withMessages(['action' => '未知的操作类型，请刷新页面后重试。']);
        }

        $validator = Validator::make($request->all(), $this->rules($action), $this->messages($action), $this->attributes());

        if ($validator->fails()) {
            $this->recordFailure($request, $action, null, $validator->errors()->first());

            throw new ValidationException($validator);
        }

        try {
            $result = match ($action) {
                'merge' => $pdf->merge($this->files($request, 'files'), $request->all()),
                'split' => $pdf->split($request->file('file'), $request->all()),
                'watermark' => $pdf->watermark($request->file('file'), $this->watermarkOptions($request)),
                'encrypt' => $pdf->encrypt($request->file('file'), $this->encryptOptions($request)),
                'convert' => $pdf->convert($this->files($request, 'files'), $request->all()),
            };
        } catch (Throwable $exception) {
            $this->recordFailure($request, $action, $this->sourceName($request), $exception->getMessage());

            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        $this->recordSuccess($request, $action, $result);

        return response()
            ->download($result['path'], $result['filename'], [
                'X-Pdf-Stats' => $this->stats($action, $result),
                'Cache-Control' => 'no-store',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    protected function rules(string $action): array
    {
        $maxKb = max(256, (int) config('pdf_tools.max_kb'));
        $maxFiles = max(2, (int) config('pdf_tools.max_files'));
        $positions = array_keys(PdfToolService::POSITIONS);

        $single = [
            'file' => ['required', 'file', 'mimes:pdf', 'max:'.$maxKb],
        ];

        return match ($action) {
            'merge' => [
                'files' => ['required', 'array', 'min:2', 'max:'.$maxFiles],
                'files.*' => ['required', 'file', 'mimes:pdf', 'max:'.$maxKb],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            'split' => $single + [
                'mode' => ['nullable', Rule::in(['each', 'chunk', 'range'])],
                'chunk_size' => ['nullable', 'integer', 'min:1', 'max:100'],
                'pages' => ['nullable', 'string', 'max:200'],
            ],
            'watermark' => $single + [
                'type' => ['nullable', Rule::in(['text', 'image'])],
                'text' => ['nullable', 'string', 'max:100'],
                'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif,bmp', 'max:'.$maxKb],
                'size' => ['nullable', 'integer', 'min:6', 'max:200'],
                'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'opacity' => ['nullable', 'integer', 'min:2', 'max:100'],
                'angle' => ['nullable', 'integer', 'min:-90', 'max:90'],
                'tile' => ['nullable', 'boolean'],
                'position' => ['nullable', Rule::in($positions)],
                'margin' => ['nullable', 'integer', 'min:0', 'max:80'],
                'scale' => ['nullable', 'integer', 'min:1', 'max:100'],
                'pages' => ['nullable', 'string', 'max:200'],
                'skip_first' => ['nullable', 'boolean'],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            'encrypt' => $single + [
                'user_password' => ['required', 'string', 'min:4', 'max:64'],
                'owner_password' => ['nullable', 'string', 'max:64'],
                'mode' => ['nullable', 'integer', Rule::in(array_keys((array) config('pdf_tools.encryption_modes')))],
                'allow_print' => ['nullable', 'boolean'],
                'allow_copy' => ['nullable', 'boolean'],
                'allow_modify' => ['nullable', 'boolean'],
                'allow_forms' => ['nullable', 'boolean'],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            'convert' => [
                'files' => ['required', 'array', 'min:1', 'max:'.$maxFiles],
                'files.*' => [
                    'required',
                    'file',
                    'mimes:jpg,jpeg,png,webp,gif,bmp,txt,md,csv,json,log,ini,yml,yaml',
                    'max:'.$maxKb,
                ],
                'page_size' => ['nullable', Rule::in(['auto', 'A4', 'A5', 'Letter'])],
                'orientation' => ['nullable', Rule::in(['auto', 'portrait', 'landscape'])],
                'margin' => ['nullable', 'numeric', 'min:0', 'max:50'],
                'font_size' => ['nullable', 'integer', 'min:6', 'max:36'],
                'filename' => ['nullable', 'string', 'max:80'],
            ],
            default => $single,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function messages(string $action): array
    {
        $maxKb = max(256, (int) config('pdf_tools.max_kb'));

        return [
            'file.required' => '请先选择需要处理的 PDF 文件。',
            'file.mimes' => '只支持 PDF 文件。',
            'file.max' => '文件体积过大，单个上限约 '.round($maxKb / 1024).' MB。',
            'files.required' => $action === 'merge' ? '请至少选择 2 个 PDF 文件。' : '请至少选择 1 个图片或文本文件。',
            'files.min' => '请至少选择 2 个 PDF 文件。',
            'files.max' => '一次最多处理 '.max(2, (int) config('pdf_tools.max_files')).' 个文件。',
            'files.*.mimes' => $action === 'merge'
                ? '合并只支持 PDF 文件。'
                : '转 PDF 支持图片（JPG / PNG / WebP / GIF / BMP）与文本（TXT / MD / CSV / JSON / LOG）。',
            'files.*.max' => '单个文件体积过大，上限约 '.round($maxKb / 1024).' MB。',
            'user_password.required' => '请填写打开密码。',
            'user_password.min' => '打开密码至少 4 位。',
            'text.required' => '请填写水印文字。',
            'image.required' => '请上传水印图片。',
            'pages.*' => '页码格式不正确，示例：1-3,5,7-9。',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function attributes(): array
    {
        return [
            'file' => 'PDF 文件',
            'files' => '文件列表',
            'image' => '水印图片',
            'text' => '水印文字',
            'user_password' => '打开密码',
            'owner_password' => '所有者密码',
            'pages' => '页码范围',
            'chunk_size' => '每份页数',
            'filename' => '输出文件名',
        ];
    }

    /**
     * 布尔值从表单读的是 '1' / '0'，这里统一成布尔。
     *
     * @return array<string, mixed>
     */
    protected function watermarkOptions(Request $request): array
    {
        return [
            'type' => (string) $request->input('type', 'text'),
            'text' => (string) $request->input('text', ''),
            'image' => $request->file('image'),
            'size' => $request->input('size', 32),
            'color' => (string) $request->input('color', '#d81b1b'),
            'opacity' => $request->input('opacity', 25),
            'angle' => $request->input('angle', 45),
            'tile' => $request->boolean('tile'),
            'position' => (string) $request->input('position', 'center'),
            'margin' => $request->input('margin', 12),
            'scale' => $request->input('scale', 25),
            'pages' => (string) $request->input('pages', ''),
            'skip_first' => $request->boolean('skip_first'),
            'filename' => $request->input('filename'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function encryptOptions(Request $request): array
    {
        return [
            'user_password' => (string) $request->input('user_password', ''),
            'owner_password' => (string) $request->input('owner_password', ''),
            'mode' => (int) $request->input('mode', 3),
            'allow_print' => $request->boolean('allow_print'),
            'allow_copy' => $request->boolean('allow_copy'),
            'allow_modify' => $request->boolean('allow_modify'),
            'allow_forms' => $request->boolean('allow_forms'),
            'filename' => $request->input('filename'),
        ];
    }

    /**
     * @return array<int, UploadedFile>
     */
    protected function files(Request $request, string $key): array
    {
        $files = $request->file($key);

        return is_array($files) ? array_values(array_filter($files)) : [];
    }

    protected function sourceName(Request $request): string
    {
        if ($request->file('file') !== null) {
            return (string) $request->file('file')?->getClientOriginalName();
        }

        $files = $this->files($request, 'files');
        $names = array_map(fn ($file) => $file->getClientOriginalName(), $files);

        return implode(' + ', array_slice($names, 0, 3));
    }

    /**
     * 统计信息（ASCII，避免响应头出现非 ASCII 字符）。
     *
     * @param  array<string, mixed>  $result
     */
    protected function stats(string $action, array $result): string
    {
        return (string) json_encode([
            'action' => $action,
            'action_label' => self::ACTIONS[$action],
            'filename' => rawurlencode((string) $result['filename']),
            'mime' => $result['mime'] ?? 'application/pdf',
            'bytes' => (int) ($result['bytes'] ?? 0),
            'pages' => (int) ($result['pages'] ?? 0),
            'files' => (int) ($result['files'] ?? 0),
            'sources' => (int) ($result['sources'] ?? 0),
            'stamped' => (int) ($result['stamped'] ?? 0),
        ], JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    protected function recordSuccess(Request $request, string $action, array $result): void
    {
        $size = $this->humanSize((int) ($result['bytes'] ?? 0));
        $pages = (int) ($result['pages'] ?? 0);
        $source = $this->sourceName($request);

        $extra = array_filter([
            'pages' => $pages > 0 ? $pages.' 页' : null,
            'files' => isset($result['files']) ? (int) $result['files'].' 个文件' : null,
            'sources' => isset($result['sources']) ? (int) $result['sources'].' 个来源' : null,
            'stamped' => isset($result['stamped']) ? '已加水印 '.(int) $result['stamped'].' 页' : null,
            'encryption' => $result['encryption'] ?? null,
            'permissions' => isset($result['permissions']) ? implode('、', (array) $result['permissions']) : null,
        ], fn ($value) => $value !== null && $value !== '');

        ToolRecord::log(
            tool: 'pdf',
            ip: (string) $request->ip(),
            input: $source === '' ? 'PDF' : $source,
            result: [
                'action' => $action,
                'action_label' => self::ACTIONS[$action],
                'filename' => $result['filename'],
                'pages' => $pages,
                'bytes' => (int) ($result['bytes'] ?? 0),
                'size_text' => $size,
                'detail' => $extra,
            ],
            title: self::ACTIONS[$action],
            message: $pages > 0
                ? sprintf('%d 页 · %s', $pages, $size)
                : $size,
            userId: $request->user()?->id,
        );
    }

    protected function recordFailure(Request $request, string $action, ?string $input, string $message): void
    {
        ToolRecord::log(
            tool: 'pdf',
            ip: (string) $request->ip(),
            input: $input === null || $input === '' ? 'PDF' : $input,
            result: null,
            title: (self::ACTIONS[$action] ?? 'PDF 工具').'失败',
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
