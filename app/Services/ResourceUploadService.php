<?php

namespace App\Services;

use App\Models\Resource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * 资源文件分片上传。
 *
 * 后台把文件切成固定大小的分片逐片提交，服务端按序号合并，因此单次请求体很小，
 * 不再受 php.ini 的 upload_max_filesize / post_max_size 限制；整文件上限（默认 60MB）
 * 在 init 与合并两个环节各校验一次。
 *
 * 目录：storage/app/.../resource-uploads/{uuid}/，合并完成后再由 consume() 挪进 resources/。
 */
class ResourceUploadService
{
    protected const ROOT = 'resource-uploads';

    /**
     * 单片大小（字节）。
     */
    public function chunkBytes(): int
    {
        return max(256, (int) config('resources.chunk_kb', 2048)) * 1024;
    }

    /**
     * 单文件上限（字节）。
     */
    public function maxBytes(): int
    {
        return max(1024, (int) config('resources.max_kb', 61440)) * 1024;
    }

    /**
     * 上限的 MB 数（提示文案用）。
     */
    public function maxMb(): int
    {
        return (int) round($this->maxBytes() / 1024 / 1024);
    }

    /**
     * 开始一次上传，返回上传号与分片大小。
     *
     * @return array{id: string, chunk_bytes: int, max_bytes: int}
     */
    public function start(string $filename, int $size, ?int $ownerUserId = null): array
    {
        $filename = $this->safeName($filename);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if ($filename === '' || $extension === '') {
            throw new RuntimeException('无法识别文件类型，请使用带扩展名的文件名。');
        }

        if ($size <= 0) {
            throw new RuntimeException('文件内容为空。');
        }

        if ($size > $this->maxBytes()) {
            throw new RuntimeException('文件体积超过上限 '.$this->maxMb().' MB，请压缩后再上传。');
        }

        $this->assertExtensionAllowed($extension);

        // 合并后的文件不会超过这个大小，提前算好分片数上限，挡住异常的超多分片
        $maxChunks = (int) ceil($this->maxBytes() / $this->chunkBytes()) + 2;

        if ((int) ceil($size / $this->chunkBytes()) > $maxChunks) {
            throw new RuntimeException('分片数量异常，请重新选择文件。');
        }

        $id = Str::uuid()->toString();

        Storage::disk('local')->makeDirectory($this->directory($id));

        $this->writeMeta($id, [
            'id' => $id,
            'filename' => $filename,
            'extension' => $extension,
            'size' => $size,
            'owner_user_id' => $ownerUserId,
            'created_at' => now()->timestamp,
            'merged' => false,
        ]);

        // 顺手清理上一次异常中断留下的临时目录（概率触发，避免每次请求都遍历磁盘）
        if (random_int(1, 10) === 1) {
            $this->cleanStale();
        }

        return ['id' => $id, 'chunk_bytes' => $this->chunkBytes(), 'max_bytes' => $this->maxBytes()];
    }

    /**
     * 保存一个分片。分片按序号命名，合并时顺序拼接。
     */
    public function chunk(string $id, int $index, UploadedFile $file, ?int $ownerUserId = null): void
    {
        if ($index < 0 || $index > 100000) {
            throw new RuntimeException('分片序号不合法。');
        }

        $meta = $this->meta($id);

        if ($meta === null) {
            throw new RuntimeException('上传已失效，请重新选择文件。');
        }

        $this->assertOwner($meta, $ownerUserId);

        $contents = @file_get_contents($file->getRealPath());

        if ($contents === false || $contents === '') {
            throw new RuntimeException('分片内容为空，请重试。');
        }

        // 单片允许比约定略大一点（浏览器切片边界），但不能离谱
        if (strlen($contents) > $this->chunkBytes() + 64 * 1024) {
            throw new RuntimeException('分片体积异常，请重新上传。');
        }

        if (Storage::disk('local')->put($this->directory($id).'/'.$index.'.part', $contents) === false) {
            throw new RuntimeException('分片写入失败，请重试。');
        }

        $meta['chunks'][(string) $index] = true;
        $this->writeMeta($id, $meta);
    }

    /**
     * 合并分片并做最终校验（体积、后缀、内容类型）。
     *
     * @return array{upload_id: string, filename: string, size: int, extension: string}
     */
    public function finish(string $id, ?int $expectedChunks = null, ?int $ownerUserId = null): array
    {
        $meta = $this->meta($id);

        if ($meta === null) {
            throw new RuntimeException('上传已失效，请重新选择文件。');
        }

        $this->assertOwner($meta, $ownerUserId);

        // 合并完成后浏览器重试 complete 时直接返回结果，避免前端因为重复请求报错
        if (($meta['merged'] ?? false) === true && $this->ready($id)) {
            return [
                'upload_id' => $id,
                'filename' => (string) ($meta['filename'] ?? ''),
                'size' => (int) ($meta['size'] ?? 0),
                'extension' => (string) ($meta['extension'] ?? ''),
            ];
        }

        $disk = Storage::disk('local');
        $directory = $this->directory($id);
        $extension = (string) ($meta['extension'] ?? '');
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

        // 以磁盘实际大小为准，客户端上报的 size 只用于提前拦截
        $size = (int) ($disk->size($target) ?: 0);

        if ($size <= 0) {
            $this->abort($id);

            throw new RuntimeException('合并后的文件为空，请重新上传。');
        }

        if ($size > $this->maxBytes()) {
            $this->abort($id);

            throw new RuntimeException('文件体积超过上限 '.$this->maxMb().' MB，请压缩后再上传。');
        }

        $this->assertExtensionAllowed($extension);
        $this->assertContentAllowed($disk->path($target));

        $meta['merged'] = true;
        $meta['size'] = $size;
        $meta['mime_type'] = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($disk->path($target));
        $this->writeMeta($id, $meta);

        return [
            'upload_id' => $id,
            'filename' => (string) ($meta['filename'] ?? ''),
            'size' => $size,
            'extension' => $extension,
        ];
    }

    /**
     * 上传号对应的文件是否已完成合并、可以直接落库。
     */
    public function ready(string $id): bool
    {
        $meta = $this->meta($id);

        if ($meta === null || ($meta['merged'] ?? false) !== true) {
            return false;
        }

        $extension = (string) ($meta['extension'] ?? '');

        return Storage::disk('local')->exists(
            $this->directory($id).'/source'.($extension !== '' ? '.'.$extension : ''),
        );
    }

    /**
     * 把合并好的文件挪到资源目录，返回资源表需要的文件字段。
     *
     * @return array{file_path: string, original_name: string, file_size: int, mime_type: string, extension: string}
     */
    public function consume(string $id, ?int $ownerUserId = null): array
    {
        if (! $this->ready($id)) {
            throw new RuntimeException('文件尚未上传完成，请重新上传。');
        }

        $meta = $this->meta($id) ?? [];
        $this->assertOwner($meta, $ownerUserId);
        $disk = Storage::disk('local');
        $extension = (string) ($meta['extension'] ?? '');
        $source = $disk->path($this->directory($id).'/source.'.$extension);
        $target = 'resources/'.Str::random(40).'.'.$extension;

        $disk->makeDirectory('resources');

        if (! @rename($source, $disk->path($target))) {
            // 跨盘 / 权限问题时的兜底
            if ($disk->put($target, $disk->get($this->directory($id).'/source.'.$extension)) === false) {
                throw new RuntimeException('文件保存失败，请重试。');
            }

            $disk->delete($this->directory($id).'/source.'.$extension);
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($disk->path($target));
        $size = (int) ($disk->size($target) ?: ($meta['size'] ?? 0));

        $this->abort($id);

        return [
            'file_path' => $target,
            'original_name' => (string) ($meta['filename'] ?? basename($target)),
            'file_size' => $size,
            'mime_type' => $mime !== '' ? $mime : 'application/octet-stream',
            'extension' => $extension,
        ];
    }

    /**
     * 取消上传，删除已收到的分片。
     */
    public function abort(string $id, ?int $ownerUserId = null): void
    {
        if (! $this->validId($id)) {
            return;
        }

        $meta = $this->meta($id);

        if ($meta !== null) {
            try {
                $this->assertOwner($meta, $ownerUserId);
            } catch (RuntimeException) {
                return;
            }
        }

        try {
            Storage::disk('local')->deleteDirectory($this->directory($id));
        } catch (Throwable) {
            /* 删不掉就留给兜底清理 */
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function assertOwner(array $meta, ?int $ownerUserId): void
    {
        $expected = $meta['owner_user_id'] ?? null;

        if ($expected === null) {
            return;
        }

        if ($ownerUserId === null || (int) $expected !== (int) $ownerUserId) {
            throw new RuntimeException('无权操作该上传任务。');
        }
    }

    /**
     * 清理过期的上传目录。
     */
    public function cleanStale(): int
    {
        $disk = Storage::disk('local');
        $ttl = max(600, (int) config('resources.temp_ttl', 3600));
        $now = now()->timestamp;
        $removed = 0;

        foreach ($disk->directories(self::ROOT) as $directory) {
            $meta = $this->meta(basename($directory));

            if ($meta === null) {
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
     * 上传号必须是 UUID，挡掉 ../ 之类的路径穿越。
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
     * 后缀白名单：与资源表单、前台类型筛选共用同一份定义。
     */
    protected function assertExtensionAllowed(string $extension): void
    {
        if (! array_key_exists($extension, Resource::EXTENSION_TYPES)) {
            throw new RuntimeException("基于安全策略，不允许上传 .{$extension} 文件。");
        }

        if (in_array($extension, Resource::BLOCKED_EXTENSIONS, true)) {
            throw new RuntimeException("基于安全策略，不允许上传 .{$extension} 文件。");
        }
    }

    /**
     * 内容兜底：即使后缀伪装，也拒绝可执行脚本。
     */
    protected function assertContentAllowed(string $path): void
    {
        $mime = strtolower((string) (new \finfo(FILEINFO_MIME_TYPE))->file($path));

        if (preg_match('/php|x-httpd|javascript|x-sh|x-shell|cgi|asp|jsp/i', $mime)) {
            throw new RuntimeException('文件内容类型不被允许，请更换文件后重试。');
        }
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
