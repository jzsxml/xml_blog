<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * 视频分片上传：把大文件切成若干片分别上传，全部到齐后在服务端按序合并。
 *
 * 上传目录放在 storage/app/private/video-uploads/{上传号} 下，与处理任务的
 * video-tools 目录分开 —— 后者在每次请求结束后会被整目录清理，放一起会被误删。
 *
 * 合并完成后返回「上传号」作为凭据，后续处理请求带 upload_token 引用该文件，
 * 于是单次请求体只相当于一片的大小，不再受 php.ini 上传限制约束。
 */
class VideoUploadService
{
    /**
     * 上传根目录（相对 local 磁盘）。
     */
    protected const ROOT = 'video-uploads';

    /**
     * 单片大小（字节）。
     */
    public function chunkBytes(): int
    {
        return max(256, (int) config('video_tools.chunk_kb', 2048)) * 1024;
    }

    /**
     * 单文件上限（字节）。
     */
    public function maxBytes(): int
    {
        return max(1024, (int) config('video_tools.max_kb')) * 1024;
    }

    /**
     * 上限的 MB 数（用于提示文案）。
     */
    public function maxMb(): int
    {
        return (int) round($this->maxBytes() / 1024 / 1024);
    }

    /**
     * 开始一次上传，返回上传号。
     *
     * @param  array<int, string>|null  $extensions  允许的扩展名，null 表示不校验
     * @return array{id: string, chunk_bytes: int}
     */
    public function start(string $filename, int $size, ?array $extensions = null, ?string $ownerIp = null): array
    {
        $filename = $this->safeName($filename);

        if ($filename === '') {
            throw new RuntimeException('缺少文件名。');
        }

        if ($size <= 0) {
            throw new RuntimeException('文件内容为空。');
        }

        if ($size > $this->maxBytes()) {
            throw new RuntimeException('文件体积超过上限 '.$this->maxMb().' MB。');
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($extensions !== null && $extension !== '' && ! in_array($extension, $extensions, true)) {
            throw new RuntimeException('不支持的文件格式（.'.$extension.'），请上传常见的视频或音频文件。');
        }

        $id = Str::uuid()->toString();

        Storage::disk('local')->makeDirectory($this->directory($id));

        $this->writeMeta($id, [
            'id' => $id,
            'filename' => $filename,
            'extension' => $extension,
            'size' => $size,
            'owner_ip' => $ownerIp !== null ? $ownerIp : '',
            'created_at' => now()->timestamp,
            'merged' => false,
        ]);

        return ['id' => $id, 'chunk_bytes' => $this->chunkBytes()];
    }

    /**
     * 保存一个分片（按索引命名，合并时按索引顺序拼接）。
     */
    public function chunk(string $id, int $index, string $contents, ?string $ownerIp = null): void
    {
        if ($index < 0 || $index > 100000) {
            throw new RuntimeException('分片序号不合法。');
        }

        if ($contents === '') {
            throw new RuntimeException('分片内容为空。');
        }

        $maxChunk = $this->chunkBytes() + (64 * 1024);

        if (strlen($contents) > $maxChunk) {
            throw new RuntimeException('单片体积超过允许上限，请按页面提示的分片大小上传。');
        }

        $meta = $this->meta($id);

        if ($meta === null) {
            throw new RuntimeException('上传已失效，请重新选择文件。');
        }

        $this->assertOwner($meta, $ownerIp);

        $disk = Storage::disk('local');
        $path = $this->directory($id).'/'.$index.'.part';

        if ($disk->put($path, $contents) === false) {
            throw new RuntimeException('分片写入失败，请重试。');
        }

        $meta['chunks'][(string) $index] = true;
        $this->writeMeta($id, $meta);
    }

    /**
     * 合并分片：按索引顺序拼接成 source.{ext}，返回上传号。
     */
    public function finish(string $id, ?int $expectedChunks = null, ?string $ownerIp = null): string
    {
        $meta = $this->meta($id);

        if ($meta === null) {
            throw new RuntimeException('上传已失效，请重新选择文件。');
        }

        $this->assertOwner($meta, $ownerIp);

        $disk = Storage::disk('local');
        $directory = $this->directory($id);
        $extension = (string) ($meta['extension'] ?? 'mp4');
        $target = $directory.'/source'.($extension !== '' ? '.'.$extension : '');

        $indices = array_map('intval', array_keys((array) ($meta['chunks'] ?? [])));
        sort($indices);

        if ($indices === []) {
            throw new RuntimeException('还没有收到任何分片，请重新上传。');
        }

        if ($expectedChunks !== null && count($indices) < $expectedChunks) {
            throw new RuntimeException(sprintf(
                '分片不完整（收到 %d / %d 片），请重新上传。',
                count($indices),
                $expectedChunks,
            ));
        }

        $handle = fopen($disk->path($target), 'wb');

        if ($handle === false) {
            throw new RuntimeException('无法创建合并文件。');
        }

        try {
            foreach ($indices as $index) {
                $part = $disk->path($directory.'/'.$index.'.part');
                $source = fopen($part, 'rb');

                if ($source === false) {
                    throw new RuntimeException(sprintf('分片 %d 缺失，请重新上传。', $index));
                }

                stream_copy_to_stream($source, $handle);
                fclose($source);

                @unlink($part);
            }
        } finally {
            fclose($handle);
        }

        // 合并后的大小以磁盘为准，避免客户端上报值不准
        $meta['merged'] = true;
        $meta['size'] = (int) ($disk->size($target) ?: $meta['size']);
        $this->writeMeta($id, $meta);

        return $id;
    }

    /**
     * 取消上传并删除已上传的分片。
     */
    public function abort(string $id, ?string $ownerIp = null): void
    {
        if (! $this->validId($id)) {
            return;
        }

        $meta = $this->meta($id);

        if ($meta !== null) {
            $this->assertOwner($meta, $ownerIp);
        }

        try {
            Storage::disk('local')->deleteDirectory($this->directory($id));
        } catch (Throwable) {
            /* 删不掉留给兜底清理 */
        }
    }

    /**
     * 上传号对应的合并文件路径；未合并或不存在时返回 null。
     */
    public function mergedPath(string $id): ?string
    {
        if (! $this->validId($id)) {
            return null;
        }

        $meta = $this->meta($id);

        if ($meta === null || ($meta['merged'] ?? false) !== true) {
            return null;
        }

        $extension = (string) ($meta['extension'] ?? 'mp4');
        $target = $this->directory($id).'/source'.($extension !== '' ? '.'.$extension : '');
        $disk = Storage::disk('local');

        return $disk->exists($target) ? $disk->path($target) : null;
    }

    /**
     * 用上传号换一个等价的 UploadedFile，交给视频处理服务复用原有代码。
     */
    public function toUploadedFile(string $id): ?\Illuminate\Http\UploadedFile
    {
        $path = $this->mergedPath($id);

        if ($path === null) {
            return null;
        }

        $meta = $this->meta($id);
        $name = (string) ($meta['filename'] ?? 'upload');

        return new \Illuminate\Http\UploadedFile($path, $name, null, null, true);
    }

    /**
     * 清理过期的上传目录（未被引用且超过保留时间）。
     */
    public function cleanStale(): int
    {
        $disk = Storage::disk('local');
        $ttl = max(600, (int) config('video_tools.temp_ttl', 1800));
        $now = now()->timestamp;
        $removed = 0;

        foreach ($disk->directories(self::ROOT) as $directory) {
            $id = basename($directory);
            $meta = $this->meta($id);

            if ($meta === null) {
                // 没有 meta 说明是残留目录，直接清掉
                $disk->deleteDirectory($directory);
                $removed++;

                continue;
            }

            if ($now - (int) ($meta['created_at'] ?? $now) > $ttl) {
                $disk->deleteDirectory($directory);
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * 删除指定上传（处理完成后调用）。
     */
    public function forget(string $id): void
    {
        $this->abort($id);
    }

    /*
    |--------------------------------------------------------------------------
    | 内部方法
    |--------------------------------------------------------------------------
    */

    protected function directory(string $id): string
    {
        return self::ROOT.'/'.$id;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function assertOwner(array $meta, ?string $ownerIp): void
    {
        $stored = trim((string) ($meta['owner_ip'] ?? ''));

        if ($stored === '' || $ownerIp === null) {
            return;
        }

        if ($stored !== $ownerIp) {
            throw new RuntimeException('无权操作该上传任务。');
        }
    }

    /**
     * 上传号必须是 UUID，避免用 ../ 之类的路径穿越到别的目录。
     */
    protected function validId(string $id): bool
    {
        return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $id) === 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function meta(string $id): ?array
    {
        if (! $this->validId($id)) {
            return null;
        }

        $disk = Storage::disk('local');
        $path = $this->directory($id).'/meta.json';

        if (! $disk->exists($path)) {
            return null;
        }

        $decoded = json_decode((string) $disk->get($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function writeMeta(string $id, array $meta): void
    {
        Storage::disk('local')->put(
            $this->directory($id).'/meta.json',
            (string) json_encode($meta, JSON_UNESCAPED_UNICODE),
        );
    }

    /**
     * 只保留文件名部分，挡掉路径与空字节。
     */
    protected function safeName(string $filename): string
    {
        $filename = str_replace(["\0", '\\'], ['', '/'], $filename);
        $filename = basename(trim($filename));

        return mb_substr($filename, 0, 180);
    }
}
