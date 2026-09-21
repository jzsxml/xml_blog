<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Intervention\Image\Alignment;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Intervention\Image\Typography\FontFactory;
use RuntimeException;
use Spatie\ImageOptimizer\OptimizerChainFactory;
use Symfony\Component\Process\ExecutableFinder;
use Throwable;

/**
 * 前台「图片处理」工具的处理内核。
 *
 * 三类能力可以任意组合（按 裁剪 → 缩放 → 水印 → 编码 的顺序执行）：
 *  - 压缩优化：intervention/image 按目标格式与质量重新编码；若服务器装有
 *    spatie/image-optimizer 依赖的命令行工具（jpegoptim、pngquant、cwebp…），
 *    再用 spatie 的优化链多压一遍；
 *  - 裁剪：按目标尺寸与对齐位置做 cover（裁剪填充）/ contain（等比留白）/ 拉伸；
 *  - 水印：文字水印（中文、颜色、透明度、九宫格位置）或图片水印（缩放 + 透明度）。
 *
 * 处理结果写到 storage/app/private/image-tools 下的临时目录，下载响应结束后即删除，
 * 磁盘上不留成品文件。
 */
class ImageToolService
{
    /**
     * 九宫格位置 → [水平对齐, 垂直对齐]，取值见 Intervention\Image\Alignment。
     */
    public const POSITIONS = [
        'top-left' => ['left', 'top'],
        'top' => ['center', 'top'],
        'top-right' => ['right', 'top'],
        'left' => ['left', 'center'],
        'center' => ['center', 'center'],
        'right' => ['right', 'center'],
        'bottom-left' => ['left', 'bottom'],
        'bottom' => ['center', 'bottom'],
        'bottom-right' => ['right', 'bottom'],
    ];

    /**
     * 允许输出的格式 → 真实扩展名。
     */
    public const FORMATS = [
        'auto' => null,
        'jpeg' => 'jpg',
        'png' => 'png',
        'webp' => 'webp',
        'gif' => 'gif',
    ];

    /**
     * 本次请求已探测过的可用命令行优化器（避免重复扫描 PATH）。
     *
     * @var array<int, string>|null
     */
    protected static ?array $binaries = null;

    /**
     * 文字水印字体，null 表示系统里找不到可用字体。
     */
    protected ?string $fontCache = null;

    protected bool $fontResolved = false;

    protected ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(Driver::class);
    }

    /**
     * 处理一张上传的图片。
     *
     * @param  array<string, mixed>  $options  见控制器里的校验规则
     * @return array{
     *     path: string, filename: string, mime: string, bytes: int, width: int, height: int,
     *     original: array{name: string, bytes: int, width: int, height: int},
     *     engine: string, operations: array<int, string>, format: string
     * }
     */
    public function process(UploadedFile $upload, array $options): array
    {
        $source = $upload->getRealPath();

        if ($source === false || ! is_readable($source)) {
            throw new RuntimeException('上传的图片无法读取，请重新选择文件。');
        }

        $original = $this->describeSource($upload, $source);

        // 必须先于 decode()：GD 解码时会一次性分配 宽×高×4 字节的位图，
        // 内存不足会是 Fatal error（不可捕获），所以只能提前按尺寸与内存预算拦截。
        $this->guardPixels(max(0, $original['width'] * $original['height']));

        try {
            $image = $this->manager->decode($source);
        } catch (Throwable $exception) {
            throw new RuntimeException('无法解析这张图片，请确认文件没有损坏，或换一张图片重试。');
        }

        $operations = [];

        $this->applyCrop($image, $options, $operations);
        $this->applyScaleDown($image, $options, $operations);
        $this->applyWatermark($image, $options, $operations);

        $quality = $this->quality($options['quality'] ?? null);
        $format = $this->resolveFormat((string) ($options['format'] ?? 'auto'), $upload, $image);

        // 输出静态格式前先去掉动画，避免只保留第一帧却仍按动图编码
        if ($format !== 'gif' && $image->isAnimated()) {
            $image->removeAnimation();
            $operations[] = 'static-frame';
        }

        $encoded = $image->encodeUsingFileExtension(
            $format,
            ...$this->encoderOptions($format, $quality),
        );

        $filename = $this->outputName($original['name'], $format, $operations);
        $path = $this->temporaryFile($format);

        $encoded->save($path);

        $engine = $this->optimizeWithBinaries($path, $quality);

        if (in_array('compress', $operations, true) === false) {
            array_unshift($operations, 'compress');
        }

        $size = @getimagesize($path) ?: [0, 0];

        return [
            'path' => $path,
            'filename' => $filename,
            'mime' => (string) ($encoded->mediaType() ?: 'image/'.$format),
            'bytes' => max(0, (int) @filesize($path)),
            'width' => (int) $size[0],
            'height' => (int) $size[1],
            'original' => $original,
            'engine' => $engine,
            'operations' => array_values(array_unique($operations)),
            'format' => $format,
        ];
    }

    /**
     * 清理上次处理残留的临时文件（正常情况下下载后已删除，这里只作兜底）。
     */
    public function cleanStaleFiles(): int
    {
        $root = $this->tempRoot();

        if (! is_dir($root)) {
            return 0;
        }

        $ttl = max(60, (int) config('image_tools.temp_ttl'));
        $removed = 0;

        foreach (glob($root.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
            if (is_file($path) && filemtime($path) < time() - $ttl) {
                @unlink($path);
                $removed++;

                continue;
            }

            // 兼容早期版本按目录存放留下的空目录
            if (is_dir($path) && count(glob($path.DIRECTORY_SEPARATOR.'*') ?: []) === 0) {
                @rmdir($path);
            }
        }

        return $removed;
    }

    /**
     * 文字水印是否可用（系统里是否有可用的 TTF/OTF 字体）。
     */
    public function supportsTextWatermark(): bool
    {
        return $this->fontPath() !== null;
    }

    /**
     * 有效可用、且已经在 PATH 中的 spatie 优化器命令行工具。
     *
     * @return array<int, string>
     */
    public function availableBinaries(): array
    {
        if (static::$binaries !== null) {
            return static::$binaries;
        }

        $finder = new ExecutableFinder();
        $found = [];

        foreach ((array) config('image_tools.binaries') as $binary) {
            if (is_string($binary) && $binary !== '' && $finder->find($binary) !== null) {
                $found[] = $binary;
            }
        }

        return static::$binaries = $found;
    }

    /**
     * 裁剪 / 缩放：宽高都填时按所选模式处理，只填一个时按最大边等比缩放。
     *
     * @param  array<string, mixed>  $options
     * @param  array<int, string>  $operations
     */
    protected function applyCrop(ImageInterface $image, array $options, array &$operations): void
    {
        if (! ($options['crop'] ?? false)) {
            return;
        }

        $width = $this->positiveInt($options['crop_width'] ?? null);
        $height = $this->positiveInt($options['crop_height'] ?? null);

        if ($width === null && $height === null) {
            throw new RuntimeException('已勾选裁剪，请至少填写目标宽度或高度。');
        }

        $alignment = $this->alignment((string) ($options['crop_position'] ?? 'center'), 'center');

        if ($width === null || $height === null) {
            // 只填了一个方向时按该方向等比缩放（不放大）
            $image->scaleDown($width, $height);
            $operations[] = 'crop';

            return;
        }

        match ((string) ($options['crop_mode'] ?? 'cover')) {
            'contain' => $image->contain($width, $height, '#ffffff', $alignment),
            'stretch' => $image->resize($width, $height),
            default => $image->cover($width, $height, $alignment),
        };

        $operations[] = 'crop';
    }

    /**
     * 限制最大尺寸（只缩小，不放大）。
     *
     * @param  array<string, mixed>  $options
     * @param  array<int, string>  $operations
     */
    protected function applyScaleDown(ImageInterface $image, array $options, array &$operations): void
    {
        $width = $this->positiveInt($options['max_width'] ?? null);
        $height = $this->positiveInt($options['max_height'] ?? null);

        if ($width === null && $height === null) {
            return;
        }

        $before = [$image->width(), $image->height()];
        $image->scaleDown($width, $height);

        if ($before !== [$image->width(), $image->height()]) {
            $operations[] = 'resize';
        }
    }

    /**
     * 水印：文字或图片。
     *
     * @param  array<string, mixed>  $options
     * @param  array<int, string>  $operations
     */
    protected function applyWatermark(ImageInterface $image, array $options, array &$operations): void
    {
        if (! ($options['watermark'] ?? false)) {
            return;
        }

        if ((string) ($options['watermark_type'] ?? 'text') === 'image') {
            $this->applyImageWatermark($image, $options, $operations);

            return;
        }

        $this->applyTextWatermark($image, $options, $operations);
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<int, string>  $operations
     */
    protected function applyTextWatermark(ImageInterface $image, array $options, array &$operations): void
    {
        $text = trim((string) ($options['watermark_text'] ?? ''));

        if ($text === '') {
            throw new RuntimeException('已勾选文字水印，请填写水印文字。');
        }

        $fontPath = $this->fontPath();

        if ($fontPath === null) {
            throw new RuntimeException('服务器上找不到可用的字体文件，暂时无法添加文字水印；可在 .env 里用 IMAGE_TOOLS_FONT 指定字体路径。');
        }

        // 字号按图片宽度的百分比计算，不同尺寸的图片观感一致
        $ratio = max(1, min(30, (int) ($options['watermark_size'] ?? 4)));
        $size = max(10, (int) round($image->width() * $ratio / 100));
        $margin = max(0, (int) ($options['watermark_margin'] ?? 24));

        [$horizontal, $vertical] = self::POSITIONS[(string) ($options['watermark_position'] ?? 'bottom-right')]
            ?? self::POSITIONS['bottom-right'];

        $font = (new FontFactory())
            ->filename($fontPath)
            ->size($size)
            ->color($this->rgba($options['watermark_color'] ?? '#ffffff', (int) ($options['watermark_opacity'] ?? 70)))
            ->align($horizontal, $vertical)
            ->font();

        [$x, $y] = $this->anchor($image->width(), $image->height(), 0, 0, $horizontal, $vertical, $margin);

        $image->text($text, $x, $y, $font);

        $operations[] = 'text-watermark';
    }

    /**
     * @param  array<string, mixed>  $options
     * @param  array<int, string>  $operations
     */
    protected function applyImageWatermark(ImageInterface $image, array $options, array &$operations): void
    {
        $file = $options['watermark_image'] ?? null;

        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            throw new RuntimeException('已勾选图片水印，请上传水印图片（建议透明 PNG）。');
        }

        try {
            $watermark = $this->manager->decode($file->getRealPath());
        } catch (Throwable $exception) {
            throw new RuntimeException('水印图片无法解析，请换一张图片重试。');
        }

        $scale = max(1, min(100, (int) ($options['watermark_scale'] ?? 20)));
        $width = max(8, (int) round($image->width() * $scale / 100));

        $watermark->scale(width: $width);

        $margin = max(0, (int) ($options['watermark_margin'] ?? 24));
        [$horizontal, $vertical] = self::POSITIONS[(string) ($options['watermark_position'] ?? 'bottom-right')]
            ?? self::POSITIONS['bottom-right'];

        [$x, $y] = $this->anchor(
            $image->width(),
            $image->height(),
            $watermark->width(),
            $watermark->height(),
            $horizontal,
            $vertical,
            $margin,
        );

        // transparency 为不透明度系数：1 表示保持水印原始透明度
        $image->insert($watermark, $x, $y, Alignment::TOP_LEFT, max(0.05, min(1, (int) ($options['watermark_opacity'] ?? 70) / 100)));

        $operations[] = 'image-watermark';
    }

    /**
     * 用 spatie/image-optimizer 再压一遍，返回实际使用的引擎标识。
     */
    protected function optimizeWithBinaries(string $path, int $quality): string
    {
        $binaries = $this->availableBinaries();

        if ($binaries === []) {
            return 'gd';
        }

        try {
            $chain = OptimizerChainFactory::create(['quality' => $quality]);

            $optimizers = array_values(array_filter(
                $chain->getOptimizers(),
                fn ($optimizer) => method_exists($optimizer, 'binaryName')
                    && in_array($optimizer->binaryName(), $binaries, true),
            ));

            if ($optimizers === []) {
                return 'gd';
            }

            $chain->setOptimizers($optimizers)
                ->setTimeout((int) config('image_tools.optimizer_timeout', 60))
                ->optimize($path);

            return 'gd+cli';
        } catch (Throwable $exception) {
            // 压缩失败不影响图片本身，继续按 GD 结果下发
            return 'gd';
        }
    }

    /**
     * 输出格式：auto 时沿用图片自身的真实格式（webp 保持 webp，其余非 jpeg 一律输出 png）。
     */
    protected function resolveFormat(string $format, UploadedFile $upload, ImageInterface $image): string
    {
        if (array_key_exists($format, self::FORMATS) && $format !== 'auto') {
            return (string) self::FORMATS[$format];
        }

        // 以解码出的真实格式为准，文件名后缀不可信
        $extension = strtolower(
            (string) ($image->origin()->fileExtension()?->value ?? $upload->getClientOriginalExtension()),
        );

        return match ($extension) {
            'jpg', 'jpeg' => 'jpg',
            'gif' => $image->isAnimated() ? 'gif' : 'png',
            'webp' => 'webp',
            default => 'png',
        };
    }

    /**
     * 质量参数只对 jpg / webp / avif 有效；png、gif 传质量会报错。
     *
     * @return array<string, int>
     */
    protected function encoderOptions(string $format, int $quality): array
    {
        return in_array($format, ['jpg', 'webp', 'avif'], true) ? ['quality' => $quality] : [];
    }

    protected function quality(mixed $value): int
    {
        $config = (array) config('image_tools.quality');
        $min = (int) ($config['min'] ?? 20);
        $max = (int) ($config['max'] ?? 100);
        $quality = (int) ($value ?? ($config['default'] ?? 82));

        return max($min, min($max, $quality));
    }

    /**
     * 九宫格位置转 Intervention 对齐值。
     */
    protected function alignment(string $position, string $fallback): string
    {
        $map = [
            'top-left' => 'top-left',
            'top' => 'top',
            'top-right' => 'top-right',
            'left' => 'left',
            'center' => 'center',
            'right' => 'right',
            'bottom-left' => 'bottom-left',
            'bottom' => 'bottom',
            'bottom-right' => 'bottom-right',
        ];

        return $map[$position] ?? $fallback;
    }

    /**
     * 计算对齐锚点坐标（含边距），配合 TOP_LEFT 插入或字体对齐使用。
     *
     * @return array{0: int, 1: int}
     */
    protected function anchor(
        int $canvasWidth,
        int $canvasHeight,
        int $itemWidth,
        int $itemHeight,
        string $horizontal,
        string $vertical,
        int $margin,
    ): array {
        $x = match ($horizontal) {
            'left' => $margin,
            'right' => $canvasWidth - $itemWidth - $margin,
            default => (int) round(($canvasWidth - $itemWidth) / 2),
        };

        $y = match ($vertical) {
            'top' => $margin,
            'bottom' => $canvasHeight - $itemHeight - $margin,
            default => (int) round(($canvasHeight - $itemHeight) / 2),
        };

        return [max(0, $x), max(0, $y)];
    }

    /**
     * 颜色 + 透明度 → rgba() 字符串。
     *
     * @param  mixed  $color  形如 #ffffff
     */
    protected function rgba(mixed $color, int $opacity): string
    {
        $hex = is_string($color) ? ltrim($color, '#') : '';

        if (preg_match('/^[0-9a-fA-F]{6}$/', $hex) !== 1) {
            $hex = 'ffffff';
        }

        [$r, $g, $b] = array_map(
            fn (string $part) => hexdec($part),
            str_split($hex, 2),
        );

        return sprintf('rgba(%d,%d,%d,%.2f)', $r, $g, $b, max(0.05, min(1, $opacity / 100)));
    }

    /**
     * 处理结果的文件名：原文件名 + 已执行的操作，避免与源文件混淆。
     *
     * @param  array<int, string>  $operations
     */
    protected function outputName(string $originalName, string $format, array $operations): string
    {
        $base = pathinfo($originalName, PATHINFO_FILENAME) ?: 'image';
        $base = Str::limit(Str::slug($base, '-') ?: 'image', 60, '');

        $labels = [
            'crop' => 'cropped',
            'resize' => 'resized',
            'text-watermark' => 'watermark',
            'image-watermark' => 'watermark',
            'compress' => 'compressed',
            'static-frame' => 'static',
        ];

        $suffixes = [];

        foreach ($operations as $operation) {
            if (isset($labels[$operation]) && ! in_array($labels[$operation], $suffixes, true)) {
                $suffixes[] = $labels[$operation];
            }
        }

        return $base.'-'.implode('-', $suffixes ?: ['processed']).'.'.$format;
    }

    /**
     * 临时文件路径：一个请求一个随机文件名，下载响应结束后会被删除，
     * 磁盘上不会留下成品文件（文件名只影响落地，不影响下载时的名字）。
     */
    protected function temporaryFile(string $format): string
    {
        $root = $this->tempRoot();

        if (! is_dir($root) && ! mkdir($root, 0775, true) && ! is_dir($root)) {
            throw new RuntimeException('无法创建临时目录，请检查 storage/app/private 的写入权限。');
        }

        $this->cleanStaleFiles();

        return $root.DIRECTORY_SEPARATOR.Str::uuid()->toString().'.'.$format;
    }

    protected function tempRoot(): string
    {
        return storage_path('app/private/image-tools');
    }

    /**
     * @return array{name: string, bytes: int, width: int, height: int}
     */
    protected function describeSource(UploadedFile $upload, string $path): array
    {
        $size = @getimagesize($path) ?: [0, 0];

        return [
            'name' => $upload->getClientOriginalName(),
            'bytes' => max(0, (int) $upload->getSize()),
            'width' => (int) $size[0],
            'height' => (int) $size[1],
        ];
    }

    /**
     * 读取「网站配置」之外的字体配置，找不到可用字体时返回 null。
     */
    protected function fontPath(): ?string
    {
        if ($this->fontResolved) {
            return $this->fontCache;
        }

        $this->fontResolved = true;

        $candidates = array_merge(
            [(string) config('image_tools.font')],
            (array) config('image_tools.font_candidates'),
        );

        foreach ($candidates as $candidate) {
            $candidate = is_string($candidate) ? trim($candidate) : '';

            if ($candidate !== '' && is_file($candidate) && is_readable($candidate)) {
                return $this->fontCache = $candidate;
            }
        }

        return $this->fontCache = null;
    }

    /**
     * 解码前的尺寸 + 内存双重拦截。
     */
    protected function guardPixels(int $pixels): void
    {
        // 头部读不出尺寸时交给 decode 去报错
        if ($pixels <= 0) {
            return;
        }

        $hardLimit = (int) config('image_tools.max_pixels');

        $this->prepareMemoryLimit();

        $budget = $this->memoryBudgetPixels();
        $limit = $budget === null ? $hardLimit : min($hardLimit, $budget);

        if ($pixels <= $limit) {
            return;
        }

        throw new RuntimeException(sprintf(
            '图片尺寸过大（%s 万像素，当前上限 %s 万像素）：%s',
            number_format($pixels / 10000, 0),
            number_format($limit / 10000, 0),
            $budget !== null && $budget < $hardLimit
                ? sprintf(
                    '受服务器内存限制（memory_limit = %s），请先在本地缩小图片再上传，或提高 php.ini 的 memory_limit。',
                    $this->memoryLimitText(),
                )
                : '请先缩小图片后再上传。',
        ));
    }

    /**
     * 当前内存上限的可读文本，例如 128M / 1.5G。
     */
    protected function memoryLimitText(): string
    {
        $bytes = $this->memoryLimitBytes();

        if ($bytes === null) {
            return '不限制';
        }

        return $bytes >= 1073741824
            ? round($bytes / 1073741824, 1).'G'
            : round($bytes / 1048576).'M';
    }

    /**
     * 尝试把内存上限放宽到配置值（只放宽、不降低；设置失败也不影响后续的内存预算拦截）。
     */
    protected function prepareMemoryLimit(): void
    {
        $target = $this->shorthandBytes((string) config('image_tools.memory_limit'));

        if ($target === null) {
            return;
        }

        $current = $this->memoryLimitBytes();

        if ($current !== null && $target <= $current) {
            return;
        }

        @ini_set('memory_limit', (string) config('image_tools.memory_limit'));
    }

    /**
     * 按当前内存上限估算还能处理多少像素；null 表示内存不受限制。
     */
    protected function memoryBudgetPixels(): ?int
    {
        $limit = $this->memoryLimitBytes();

        if ($limit === null) {
            return null;
        }

        $reserve = max(0, (int) config('image_tools.memory_reserve_kb')) * 1024;
        $factor = max(1.0, (float) config('image_tools.memory_factor'));
        $available = $limit - memory_get_usage(true) - $reserve;

        if ($available <= 0) {
            return 0;
        }

        return (int) floor($available / (4 * $factor));
    }

    /**
     * 当前 PHP 内存上限（字节）；不限时返回 null。
     */
    protected function memoryLimitBytes(): ?int
    {
        return $this->shorthandBytes((string) ini_get('memory_limit'));
    }

    /**
     * 把「128M / 1G / -1」这类配置解析成字节数。
     */
    protected function shorthandBytes(string $value): ?int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return null;
        }

        $number = (int) $value;

        if ($number <= 0) {
            return null;
        }

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    protected function positiveInt(mixed $value): ?int
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $number = (int) $value;

        return $number > 0 ? $number : null;
    }
}
