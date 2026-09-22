<?php

namespace App\Services;

use App\Support\Video\Vp9Format;
use App\Support\Video\X265Format;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\Format\Video\DefaultVideo;
use FFMpeg\Format\Video\X264;
use FFMpeg\Filters\Video\VideoFilters;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;
use ProtoneMedia\LaravelFFMpeg\Filters\WatermarkFactory;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

/**
 * 前台「视频处理」工具的处理内核（pbmedia/laravel-ffmpeg + ffmpeg）。
 *
 * 五项能力：
 *  - 转码：MP4(H.264/H.265)、WebM(VP9)，可选分辨率、码率档位、截取时间段；
 *  - 截图：指定时间点单张（JPG/PNG），或按间隔批量截图并打包 ZIP；
 *  - 合并：多个视频拼接（直接拼接 / 先统一参数再拼接）；
 *  - 水印：图片水印（九宫格位置、缩放）或文字水印（drawtext，支持中文）；
 *  - 提取音频：MP3 / M4A / WAV / FLAC，支持截取时间段。
 *
 * 中间文件写在 storage/app/private/video-tools/{任务号} 下，下载完成后整目录删除。
 */
class VideoToolService
{
    /**
     * 视频信息缓存（同一任务内避免重复 ffprobe）。
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $probeCache = [];

    /**
     * 本次请求创建的任务目录（下载完成后整体删除，可重复清理）。
     *
     * @var array<int, string>
     */
    protected array $jobs = [];

    protected bool $shutdownRegistered = false;

    /**
     * 输出格式 → [扩展名, 说明]。
     */
    public const VIDEO_FORMATS = [
        'mp4-h264' => 'MP4 · H.264（兼容性最好）',
        'mp4-h265' => 'MP4 · H.265（体积更小）',
        'webm-vp9' => 'WebM · VP9（网页播放）',
    ];

    public const AUDIO_FORMATS = [
        'mp3' => 'MP3',
        'm4a' => 'M4A / AAC',
        'wav' => 'WAV（无损）',
        'flac' => 'FLAC（无损压缩）',
    ];

    public const RESOLUTIONS = [
        'keep' => '保持原分辨率',
        '1080p' => '1080p（1920 × 1080）',
        '720p' => '720p（1280 × 720）',
        '480p' => '480p（854 × 480）',
        '360p' => '360p（640 × 360）',
    ];

    /**
     * 画质档位 → [视频码率 kbps, 音频码率 kbps]。
     */
    protected const QUALITIES = [
        'high' => [4000, 192],
        'medium' => [2000, 128],
        'low' => [1000, 96],
    ];

    /**
     * 分辨率档位 → [宽, 高]。
     */
    protected const RESOLUTION_SIZES = [
        '1080p' => [1920, 1080],
        '720p' => [1280, 720],
        '480p' => [854, 480],
        '360p' => [640, 360],
    ];

    /**
     * 音频格式 → [编码器, MIME]（php-ffmpeg 的 Aac 默认用 libfdk_aac，多数 ffmpeg 并不带，这里统一用原始命令）。
     */
    protected const AUDIO_CODECS = [
        'mp3' => ['libmp3lame', 'audio/mpeg'],
        'm4a' => ['aac', 'audio/mp4'],
        'wav' => ['pcm_s16le', 'audio/wav'],
        'flac' => ['flac', 'audio/flac'],
    ];

    /**
     * 九宫格位置 → [水平, 垂直]。
     */
    public const POSITIONS = [
        'top-left' => ['left', 'top'],
        'top' => ['center', 'top'],
        'top-right' => ['right', 'top'],
        'left' => ['left', 'middle'],
        'center' => ['center', 'middle'],
        'right' => ['right', 'middle'],
        'bottom-left' => ['left', 'bottom'],
        'bottom' => ['center', 'bottom'],
        'bottom-right' => ['right', 'bottom'],
    ];

    protected ImageManager $images;

    public function __construct()
    {
        $this->images = new ImageManager(GdDriver::class);

        // 让 laravel-ffmpeg 使用本项目的配置（二进制路径、超时、线程数）
        config([
            'laravel-ffmpeg.ffmpeg.binaries' => (string) config('video_tools.ffmpeg'),
            'laravel-ffmpeg.ffprobe.binaries' => (string) config('video_tools.ffprobe'),
            'laravel-ffmpeg.timeout' => max(60, (int) config('video_tools.timeout')),
            'laravel-ffmpeg.ffmpeg.threads' => config('video_tools.threads'),
        ]);

        // 视频转码可能远超 PHP 默认的最长执行时间，这里按配置放宽
        if (function_exists('set_time_limit')) {
            @set_time_limit(max(120, (int) config('video_tools.timeout') + 60));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 视频信息
    |--------------------------------------------------------------------------
    */

    /**
     * 读取视频基础信息（时长、分辨率、编码、体积）。
     *
     * @return array<string, mixed>
     */
    public function info(UploadedFile $file): array
    {
        $job = $this->workspace();
        $relative = $this->store($file, $job);
        $meta = $this->probe($relative);
        $this->guardDuration($meta);

        return $this->result($job, Storage::disk('local')->path($relative), basename($relative), 'video/mp4', [
            'meta' => $meta,
            'duration' => $meta['duration'],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 转码
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function transcode(UploadedFile $file, array $options): array
    {
        $job = $this->workspace();
        $relative = $this->store($file, $job);
        $meta = $this->probe($relative);
        $this->guardDuration($meta);

        $key = (string) ($options['format'] ?? 'mp4-h264');
        $extension = $key === 'webm-vp9' ? 'webm' : 'mp4';
        $target = $job.'/output.'.$extension;

        $format = $this->videoFormat($key);
        $this->applyQuality($format, (string) ($options['quality'] ?? 'medium'));
        $exporter = FFMpeg::open($relative)->export()->inFormat($format);

        $size = self::RESOLUTION_SIZES[(string) ($options['resolution'] ?? 'keep')] ?? null;

        if ($size !== null && $this->isDownscale($meta, $size)) {
            $exporter->resize($size[0], $size[1], 'inset');
        }

        $start = max(0.0, (float) ($options['start'] ?? 0));
        $duration = max(0.0, (float) ($options['duration'] ?? 0));

        if ($start > 0 || $duration > 0) {
            $exporter->addFilter(function (VideoFilters $filters) use ($start, $duration) {
                $filters->clip(
                    TimeCode::fromSeconds($start),
                    $duration > 0 ? TimeCode::fromSeconds($duration) : null,
                );
            });
        }

        $this->quiet(fn () => $exporter->save($target));

        return $this->result($job, $this->absolute($target), $this->outputName($options['filename'] ?? null, 'transcoded', $extension), $extension === 'webm' ? 'video/webm' : 'video/mp4', [
            'meta' => $this->probe($target),
            'duration' => $this->probe($target)['duration'],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 截图
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function screenshot(UploadedFile $file, array $options): array
    {
        $job = $this->workspace();
        $relative = $this->store($file, $job);
        $meta = $this->probe($relative);
        $this->guardDuration($meta);

        $width = (int) ($options['width'] ?? 0);
        $format = (string) ($options['image_format'] ?? 'jpg') === 'png' ? 'png' : 'jpg';

        if ((string) ($options['mode'] ?? 'single') === 'interval') {
            return $this->intervalScreenshots($job, $relative, $meta, $width, $format, $options);
        }

        $time = min(max(0.0, (float) ($options['time'] ?? 0)), max(0.0, $meta['duration'] - 0.1));
        $target = $job.'/shot-'.number_format($time, 1, '.', '').'.'.$format;

        $this->quiet(fn () => FFMpeg::open($relative)
            ->getFrameFromSeconds($time)
            ->export()
            ->save($target));

        $this->resizeImage($target, $width, 92);

        return $this->result($job, $this->absolute($target), $this->outputName($options['filename'] ?? null, 'shot', $format), $format === 'png' ? 'image/png' : 'image/jpeg', [
            'shots' => 1,
            'width' => (int) (getimagesize($this->absolute($target))[0] ?? 0),
            'height' => (int) (getimagesize($this->absolute($target))[1] ?? 0),
        ]);
    }

    /**
     * 按间隔批量截图并打包成 ZIP。
     *
     * @param  array<string, mixed>  $meta
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    protected function intervalScreenshots(string $job, string $relative, array $meta, int $width, string $format, array $options): array
    {
        $duration = max(0.5, (float) $meta['duration']);
        $interval = max(0.5, min(600.0, (float) ($options['interval'] ?? 5)));
        $shots = (int) floor($duration / $interval) + 1;
        $max = max(1, (int) config('video_tools.max_shots'));

        if ($shots > $max) {
            throw new RuntimeException(sprintf(
                '按 %s 秒间隔会生成 %d 张截图，超过上限 %d 张；请把间隔调大一些。',
                rtrim(rtrim(number_format($interval, 1, '.', ''), '0'), '.'),
                $shots,
                $max,
            ));
        }

        // 截图直接落在任务目录里（不再建子目录，便于下载后一次性清理干净）
        $pattern = $job.'/frame-%03d.'.$format;

        $this->quiet(fn () => FFMpeg::open($relative)
            ->exportFramesByInterval($interval, $width > 0 ? $width : null, null, 92)
            ->save($pattern));

        $disk = Storage::disk('local');
        $files = array_values(array_filter(
            $disk->files($job),
            fn (string $path) => str_starts_with(basename($path), 'frame-'),
        ));
        sort($files);

        if ($files === []) {
            throw new RuntimeException('截图失败，请换一个视频或调整间隔后重试。');
        }

        $zipRelative = $job.'/shots.zip';
        $zip = $this->openZip($this->absolute($zipRelative));

        foreach ($files as $index => $path) {
            $zip->addFromString(
                sprintf('shot-%02d.%s', $index + 1, $format),
                (string) $disk->get($path),
            );
        }

        $zip->close();

        return $this->result($job, $this->absolute($zipRelative), $this->outputName($options['filename'] ?? null, 'shots', 'zip'), 'application/zip', [
            'shots' => count($files),
            'bytes' => (int) (filesize($this->absolute($zipRelative)) ?: 0),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 合并
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<int, UploadedFile>  $files
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function merge(array $files, array $options): array
    {
        $max = max(2, (int) config('video_tools.max_files'));

        if (count($files) > $max) {
            throw new RuntimeException('一次最多合并 '.$max.' 个视频，请分批处理。');
        }

        $job = $this->workspace();
        $sources = [];
        $total = 0.0;

        foreach ($files as $index => $file) {
            $relative = $this->store($file, $job, 'input-'.($index + 1).'.'.$this->extensionOf($file));
            $meta = $this->probe($relative);
            $total += (float) $meta['duration'];
            $sources[] = $relative;
        }

        $this->guardDuration(['duration' => $total]);

        if ((string) ($options['mode'] ?? 'copy') === 'unify') {
            $sources = $this->unify($job, $sources);
        }

        $target = $job.'/merged.mp4';

        $this->quiet(fn () => FFMpeg::fromDisk('local')
            ->open($sources)
            ->export()
            ->inFormat(new X264('aac', 'libx264'))
            ->concatWithoutTranscoding()
            ->save($target));

        $meta = $this->probe($target);

        return $this->result($job, $this->absolute($target), $this->outputName($options['filename'] ?? null, 'merged', 'mp4'), 'video/mp4', [
            'meta' => $meta,
            'duration' => $meta['duration'],
            'sources' => count($files),
            'unified' => (string) ($options['mode'] ?? 'copy') === 'unify',
        ]);
    }

    /**
     * 先把所有视频统一成同样的编码参数，再交给 concat 直接拼接。
     *
     * @param  array<int, string>  $sources
     * @return array<int, string>
     */
    protected function unify(string $job, array $sources): array
    {
        $reference = $this->probe($sources[0]);
        $width = $this->even((int) $reference['width']);
        $height = $this->even((int) $reference['height']);
        $fps = min(60, max(10, (int) round((float) ($reference['fps'] ?? 25))));
        $outputs = [];

        foreach ($sources as $index => $source) {
            $target = $job.'/unified-'.($index + 1).'.mp4';

            $this->runFfmpeg([
                '-i', $this->absolute($source),
                '-vf', sprintf(
                    'scale=%d:%d:force_original_aspect_ratio=decrease,pad=%d:%d:(ow-iw)/2:(oh-ih)/2,setsar=1,fps=%d',
                    $width,
                    $height,
                    $width,
                    $height,
                    $fps,
                ),
                '-c:v', 'libx264',
                '-preset', 'veryfast',
                '-pix_fmt', 'yuv420p',
                '-c:a', 'aac',
                '-ar', '44100',
                '-ac', '2',
                $this->absolute($target),
            ]);

            $outputs[] = $target;
        }

        return $outputs;
    }

    /*
    |--------------------------------------------------------------------------
    | 水印
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function watermark(UploadedFile $file, array $options): array
    {
        $job = $this->workspace();
        $relative = $this->store($file, $job);
        $meta = $this->probe($relative);
        $this->guardDuration($meta);

        $target = $job.'/watermarked.mp4';
        $type = (string) ($options['type'] ?? 'image');

        $format = new X264('aac', 'libx264');
        $this->applyQuality($format, (string) ($options['quality'] ?? 'medium'));

        $exporter = FFMpeg::open($relative)->export()->inFormat($format);

        if ($type === 'text') {
            $exporter->addFilter(['-vf', $this->drawtext($options, $meta)]);
        } else {
            $watermark = $this->watermarkFile($job, $options, $meta);
            [$horizontal, $vertical, $offsetX, $offsetY] = $this->watermarkAlignment($options);

            $exporter->addWatermark(function (WatermarkFactory $factory) use ($watermark, $horizontal, $vertical, $offsetX, $offsetY) {
                $factory->fromDisk('local')
                    ->open($watermark)
                    ->horizontalAlignment($horizontal, $offsetX)
                    ->verticalAlignment($vertical, $offsetY);
            });
        }

        $this->quiet(fn () => $exporter->save($target));

        $result = $this->probe($target);

        return $this->result($job, $this->absolute($target), $this->outputName($options['filename'] ?? null, 'watermarked', 'mp4'), 'video/mp4', [
            'meta' => $result,
            'duration' => $result['duration'],
            'watermark_type' => $type,
        ]);
    }

    /**
     * 准备水印图片（必要时按比例缩放），返回 relative 路径。
     *
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $meta
     */
    protected function watermarkFile(string $job, array $options, array $meta): string
    {
        $file = $options['image'] ?? null;

        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            throw new RuntimeException('请上传水印图片（建议使用透明 PNG）。');
        }

        $relative = $this->store($file, $job, 'watermark.'.$this->extensionOf($file));
        $scale = max(1, min(100, (int) ($options['scale'] ?? 20)));
        $targetWidth = max(8, (int) round(((int) $meta['width']) * $scale / 100));

        try {
            $image = $this->images->decode($this->absolute($relative));

            if ($image->width() > $targetWidth) {
                $image->scaleDown(width: $targetWidth);
                $image->save($this->absolute($relative));
            }
        } catch (Throwable $exception) {
            // 缩放失败时直接用原图
        }

        return $relative;
    }

    /**
     * 生成 drawtext 滤镜表达式。
     *
     * @param  array<string, mixed>  $options
     * @param  array<string, mixed>  $meta
     */
    protected function drawtext(array $options, array $meta): string
    {
        $text = trim((string) ($options['text'] ?? ''));

        if ($text === '') {
            throw new RuntimeException('请填写水印文字。');
        }

        $font = $this->fontPath();

        if ($font === null) {
            throw new RuntimeException('服务器上找不到可用的字体文件，暂时无法添加文字水印；可用 VIDEO_TOOLS_FONT 指定字体路径。');
        }

        // 字号默认按视频高度的 5% 计算，避免不同分辨率差异过大
        $size = (int) ($options['size'] ?? 0);

        if ($size < 8) {
            $size = max(12, (int) round(((int) $meta['height']) * 0.05));
        }

        $margin = max(0, (int) ($options['margin'] ?? 20));
        [$horizontal, $vertical] = self::POSITIONS[(string) ($options['position'] ?? 'bottom-right')] ?? self::POSITIONS['bottom-right'];

        $x = match ($horizontal) {
            'left' => (string) $margin,
            'right' => 'w-text_w-'.$margin,
            default => '(w-text_w)/2',
        };

        $y = match ($vertical) {
            'top' => (string) $margin,
            'bottom' => 'h-text_h-'.$margin,
            default => '(h-text_h)/2',
        };

        return sprintf(
            "drawtext=fontfile='%s':text='%s':x=%s:y=%s:fontsize=%d:fontcolor=%s@%.2f",
            $this->escapeDrawtext($font, true),
            $this->escapeDrawtext($text),
            $x,
            $y,
            $size,
            $this->hexColor((string) ($options['color'] ?? '#ffffff')),
            $this->opacity($options['opacity'] ?? 70),
        );
    }

    /**
     * 水印位置 → [水平对齐, 垂直对齐, 水平偏移, 垂直偏移]。
     *
     * @param  array<string, mixed>  $options
     * @return array{0: string, 1: string, 2: int, 3: int}
     */
    protected function watermarkAlignment(array $options): array
    {
        $margin = max(0, (int) ($options['margin'] ?? 16));
        [$horizontal, $vertical] = self::POSITIONS[(string) ($options['position'] ?? 'bottom-right')] ?? self::POSITIONS['bottom-right'];

        return [
            $horizontal === 'left' ? WatermarkFactory::LEFT : ($horizontal === 'right' ? WatermarkFactory::RIGHT : WatermarkFactory::CENTER),
            $vertical === 'top' ? WatermarkFactory::TOP : ($vertical === 'bottom' ? WatermarkFactory::BOTTOM : WatermarkFactory::CENTER),
            $horizontal === 'center' ? 0 : $margin,
            $vertical === 'middle' ? 0 : $margin,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 提取音频
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function audio(UploadedFile $file, array $options): array
    {
        $job = $this->workspace();
        $relative = $this->store($file, $job);
        $meta = $this->probe($relative);
        $this->guardDuration($meta);

        if (! ($meta['has_audio'] ?? false)) {
            throw new RuntimeException('这个视频没有音轨，无法提取音频。');
        }

        $key = (string) ($options['format'] ?? 'mp3');
        $key = array_key_exists($key, self::AUDIO_FORMATS) ? $key : 'mp3';
        $bitrate = max(32, min(320, (int) ($options['bitrate'] ?? 192)));
        [$codec, $mime] = self::AUDIO_CODECS[$key];
        $target = $job.'/audio.'.$key;

        $arguments = [];
        $start = max(0.0, (float) ($options['start'] ?? 0));
        $duration = max(0.0, (float) ($options['duration'] ?? 0));

        // -ss 放在 -i 之前，按关键帧快速定位
        if ($start > 0) {
            $arguments[] = '-ss';
            $arguments[] = (string) $start;
        }

        $arguments[] = '-i';
        $arguments[] = $this->absolute($relative);

        if ($duration > 0) {
            $arguments[] = '-t';
            $arguments[] = (string) $duration;
        }

        $arguments[] = '-vn';
        $arguments[] = '-c:a';
        $arguments[] = $codec;

        if (in_array($key, ['mp3', 'm4a'], true)) {
            $arguments[] = '-b:a';
            $arguments[] = $bitrate.'k';
        }

        $arguments[] = $this->absolute($target);

        $this->runFfmpeg($arguments);

        return $this->result($job, $this->absolute($target), $this->outputName($options['filename'] ?? null, 'audio', $key), $mime, [
            'format_label' => self::AUDIO_FORMATS[$key],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 编码参数
    |--------------------------------------------------------------------------
    */

    protected function videoFormat(string $key): DefaultVideo
    {
        return match ($key) {
            'mp4-h265' => new X265Format,
            'webm-vp9' => new Vp9Format,
            default => new X264('aac', 'libx264'),
        };
    }

    /**
     * 按画质档位设置码率与编码器预设。
     */
    protected function applyQuality(DefaultVideo $format, string $quality): void
    {
        [$video, $audio] = self::QUALITIES[$quality] ?? self::QUALITIES['medium'];

        $format->setKiloBitrate($video);
        $format->setAudioKiloBitrate($audio);

        if (method_exists($format, 'setPasses')) {
            $format->setPasses(1);
        }

        $format->setAdditionalParameters(match (true) {
            $format instanceof Vp9Format => ['-row-mt', '1', '-deadline', 'good', '-cpu-used', '3'],
            $format instanceof X265Format => ['-preset', 'veryfast', '-tag:v', 'hvc1', '-movflags', '+faststart'],
            default => ['-preset', 'veryfast', '-movflags', '+faststart'],
        });
    }

    /*
    |--------------------------------------------------------------------------
    | 任务目录与文件
    |--------------------------------------------------------------------------
    */

    /**
     * 创建本次处理的任务目录（local 磁盘下的相对路径）。
     */
    protected function workspace(): string
    {
        $this->cleanStale();

        $job = 'video-tools/'.Str::uuid()->toString();
        Storage::disk('local')->makeDirectory($job);
        $this->jobs[] = $job;

        // 请求结束后再兜底清理一次：此时所有文件句柄都已释放，目录能删得更干净
        if (! $this->shutdownRegistered) {
            $this->shutdownRegistered = true;
            register_shutdown_function(fn () => $this->cleanupAll());
        }

        return $job;
    }

    /**
     * 把上传文件存进任务目录，返回相对路径。
     */
    protected function store(UploadedFile $file, string $job, ?string $name = null): string
    {
        if (! $file->isValid()) {
            throw new RuntimeException('文件「'.$file->getClientOriginalName().'」上传失败，请重新选择。');
        }

        $maxKb = max(1024, (int) config('video_tools.max_kb'));

        if ($file->getSize() > $maxKb * 1024) {
            throw new RuntimeException('「'.$file->getClientOriginalName().'」超过单文件上限 '.round($maxKb / 1024).' MB。');
        }

        $name ??= 'input.'.$this->extensionOf($file);
        $path = $file->storeAs($job, $name, 'local');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('文件保存失败，请检查 storage 目录的写入权限。');
        }

        return $path;
    }

    /**
     * 读取媒体信息（ffprobe）。
     *
     * @return array<string, mixed>
     */
    protected function probe(string $relative): array
    {
        if (isset($this->probeCache[$relative])) {
            return $this->probeCache[$relative];
        }

        $absolute = $this->absolute($relative);

        if (! is_file($absolute)) {
            throw new RuntimeException('文件不存在或已被清理，请重新上传。');
        }

        try {
            $probe = $this->quiet(fn () => FFMpeg::fromDisk('local')
                ->open($relative)
                ->getDriver()
                ->getFFProbe());
        } catch (Throwable $exception) {
            throw new RuntimeException($this->friendlyError($exception->getMessage()));
        }

        $streams = $probe->streams($absolute);
        $format = $probe->format($absolute);
        $video = $streams->videos()->first();
        $audio = $streams->audios()->first();

        $duration = (float) ($format->get('duration') ?: 0);
        $width = (int) ($video?->get('width') ?: 0);
        $height = (int) ($video?->get('height') ?: 0);
        $fps = 0.0;

        if ($video !== null) {
            $rate = (string) $video->get('r_frame_rate');

            if (str_contains($rate, '/')) {
                [$num, $den] = array_map('floatval', explode('/', $rate));
                $fps = $den > 0 ? $num / $den : 0.0;
            }
        }

        if ($duration <= 0 && $video === null && $audio === null) {
            throw new RuntimeException('无法识别这个文件，请确认是有效的视频或音频文件。');
        }

        return $this->probeCache[$relative] = [
            'duration' => round($duration, 3),
            'duration_text' => $this->durationText($duration),
            'width' => $width,
            'height' => $height,
            'resolution' => $width > 0 ? $width.'×'.$height : '',
            'fps' => round($fps, 2),
            'video_codec' => (string) ($video?->get('codec_name') ?: ''),
            'audio_codec' => (string) ($audio?->get('codec_name') ?: ''),
            'has_audio' => $audio !== null,
            'bytes' => (int) ($format->get('size') ?: filesize($absolute)),
        ];
    }

    protected function guardDuration(array $meta): void
    {
        $max = max(1, (int) config('video_tools.max_duration'));

        if ((float) ($meta['duration'] ?? 0) > $max) {
            throw new RuntimeException(sprintf(
                '视频时长 %s 超过上限 %s，请先用「转码」里的时间段截取后重试。',
                $this->durationText((float) $meta['duration']),
                $this->durationText($max),
            ));
        }
    }

    /**
     * 目标分辨率是否小于源视频（只缩小、不放大）。
     *
     * @param  array<string, mixed>  $meta
     * @param  array{0: int, 1: int}  $size
     */
    protected function isDownscale(array $meta, array $size): bool
    {
        $height = (int) ($meta['height'] ?? 0);

        return $height > 0 && $size[1] < $height;
    }

    /**
     * 截图后按宽度缩放（ffmpeg 的 Frame 不支持缩放滤镜，这里用 GD 处理）。
     */
    protected function resizeImage(string $relative, int $width, int $quality): void
    {
        if ($width <= 0) {
            return;
        }

        try {
            $image = $this->images->decode($this->absolute($relative));

            if ($image->width() > $width) {
                $image->scaleDown(width: $width);
                $image->save($this->absolute($relative), quality: $quality);
            }
        } catch (Throwable $exception) {
            // 缩放失败时保留原图
        }
    }

    /**
     * 删除本次请求创建的所有任务目录（下载完成后调用，可重复调用）。
     */
    public function cleanupAll(): void
    {
        foreach ($this->jobs as $job) {
            $this->deleteJob($job);
        }
    }

    /**
     * 删除单个任务目录：先用 Flysystem，再用本地递归删除兜底。
     */
    protected function deleteJob(string $job): void
    {
        if (! str_starts_with($job, 'video-tools/')) {
            return;
        }

        try {
            Storage::disk('local')->deleteDirectory($job);
        } catch (Throwable $exception) {
            // 交给下面的兜底删除
        }

        $absolute = $this->absolute($job);

        // Windows 上刚写入过的目录句柄可能还没释放，稍等后再兜底删一次
        foreach ([0, 200000] as $delay) {
            if (! is_dir($absolute)) {
                return;
            }

            if ($delay > 0) {
                usleep($delay);
            }

            try {
                File::deleteDirectory($absolute);
            } catch (Throwable $exception) {
                // 仍失败时留给 cleanStale() 过期清理
            }
        }
    }

    /**
     * 清理过期的任务目录（兜底）。
     */
    public function cleanStale(): int
    {
        $root = 'video-tools';
        $disk = Storage::disk('local');

        if (! $disk->exists($root)) {
            return 0;
        }

        $ttl = max(60, (int) config('video_tools.temp_ttl'));
        $removed = 0;

        foreach ($disk->directories($root) as $directory) {
            $absolute = $this->absolute($directory);

            if (@filemtime($absolute) < time() - $ttl) {
                $disk->deleteDirectory($directory);
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * 运行原始 ffmpeg 命令（统一参数、转封装等 php-ffmpeg 不便表达的场合）。
     *
     * @param  array<int, string>  $arguments
     */
    protected function runFfmpeg(array $arguments): void
    {
        $binary = (string) config('video_tools.ffmpeg');
        $process = new Process(array_merge([$binary, '-y', '-hide_banner', '-loglevel', 'error'], $arguments));
        $process->setTimeout(max(60, (int) config('video_tools.timeout')));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException($this->friendlyError($process->getErrorOutput()));
        }
    }

    /**
     * 把 ffmpeg 的报错换成更可读的提示。
     */
    protected function friendlyError(string $message): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $message) ?? '');

        if ($message === '') {
            return '视频处理失败，请换一个文件或调整参数后重试。';
        }

        if (preg_match('/Invalid data found|moov atom not found|does not contain any stream|Unable to probe|No video stream|No audio stream/i', $message) === 1) {
            return '这个文件不是有效的视频 / 音频（可能已损坏或格式不支持）。';
        }

        if (stripos($message, 'Unknown encoder') !== false) {
            return '服务器上的 ffmpeg 缺少所需的编码器：'.$message;
        }

        if (stripos($message, 'No space left') !== false) {
            return '服务器磁盘空间不足，请稍后再试。';
        }

        return '视频处理失败：'.Str::limit($message, 300);
    }

    /*
    |--------------------------------------------------------------------------
    | 通用工具
    |--------------------------------------------------------------------------
    */

    /**
     * 结果结构。
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function result(string $job, string $path, string $filename, string $mime, array $extra = []): array
    {
        return array_merge([
            'job' => $job,
            'path' => $path,
            'filename' => $filename,
            'mime' => $mime,
            'bytes' => (int) (@filesize($path) ?: 0),
        ], $extra);
    }

    protected function outputName(mixed $requested, string $fallback, string $extension): string
    {
        $name = is_string($requested) ? trim($requested) : '';
        $name = pathinfo($name, PATHINFO_FILENAME);
        $name = preg_replace('/[\\\\\/:*?"<>|]+/', '-', $name) ?? '';
        $name = $name === '' ? $fallback : Str::limit(trim($name), 80, '');

        return $name.'.'.$extension;
    }

    protected function extensionOf(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: (string) $file->extension());

        return preg_match('/^[a-z0-9]{2,5}$/', $extension) === 1 ? $extension : 'mp4';
    }

    protected function absolute(string $relative): string
    {
        return Storage::disk('local')->path($relative);
    }

    protected function even(int $value): int
    {
        return $value % 2 === 0 ? max(2, $value) : max(2, $value - 1);
    }

    protected function durationText(float $seconds): string
    {
        $seconds = max(0, (int) round($seconds));
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rest = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $rest)
            : sprintf('%d:%02d', $minutes, $rest);
    }

    protected function opacity(mixed $value): float
    {
        return max(0.05, min(1.0, ((float) ($value ?? 100)) / 100));
    }

    protected function hexColor(string $color): string
    {
        $color = ltrim(trim($color), '#');

        return preg_match('/^[0-9a-fA-F]{6}$/', $color) === 1 ? $color : 'ffffff';
    }

    protected function fontPath(): ?string
    {
        $candidates = array_merge(
            [(string) config('video_tools.font')],
            (array) config('video_tools.font_candidates'),
        );

        foreach ($candidates as $candidate) {
            $candidate = is_string($candidate) ? trim($candidate) : '';

            if ($candidate !== '' && is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * drawtext 参数转义（Windows 路径的冒号、文本里的引号与百分号）。
     */
    protected function escapeDrawtext(string $value, bool $path = false): string
    {
        $value = str_replace('\\', '/', $value);

        if ($path) {
            return str_replace(':', '\\:', $value);
        }

        return str_replace(["'", ':', '%', ','], ["\\'", '\\:', '\\%', '\\,'], $value);
    }

    protected function openZip(string $path): ZipArchive
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('服务器未安装 zip 扩展，无法打包多张截图。');
        }

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('无法创建打包文件，请稍后重试。');
        }

        return $zip;
    }

    /**
     * php-ffmpeg 在 PHP 8.5 上会触发 SplObjectStorage::attach 的弃用通知，
     * 这里在调用期间临时屏蔽弃用级别，避免日志被刷屏。
     */
    protected function quiet(callable $callback): mixed
    {
        $previous = error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

        try {
            return $callback();
        } finally {
            error_reporting($previous);
        }
    }
}
