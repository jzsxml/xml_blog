<?php

namespace App\Models;

use App\Models\Concerns\RendersContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * 资源下载：文档、压缩包、安装包等文件，支持本地文件与网盘链接两种来源。
 */
class Resource extends Model
{
    use HasFactory;
    use RendersContent;

    /**
     * 可用状态。
     */
    public const STATUSES = [
        'published' => '已发布',
        'draft' => '已下架',
    ];

    /**
     * 资源来源。
     */
    public const SOURCE_TYPES = [
        'file' => '本地文件上传',
        'netdisk' => '网盘链接',
    ];

    /**
     * 支持的网盘。
     */
    public const NETDISK_PROVIDERS = [
        'baidu' => '百度网盘',
        'aliyun' => '阿里云盘',
        'quark' => '夸克网盘',
        'cloud189' => '天翼云盘',
        'xunlei' => '迅雷云盘',
        'lanzou' => '蓝奏云',
        'other' => '其他网盘',
    ];

    /**
     * 文件类型分组。
     */
    public const TYPE_GROUPS = [
        'pdf' => 'PDF 文档',
        'archive' => '压缩包',
        'app' => '安装程序',
        'doc' => '办公文档',
        'text' => '文本 / 代码',
        'media' => '图片 / 音视频',
        'netdisk' => '网盘资源',
        'other' => '其他文件',
    ];

    /**
     * 后缀 → 分组（同时用于前台类型筛选）。
     */
    public const EXTENSION_TYPES = [
        'pdf' => 'pdf',
        'zip' => 'archive',
        'rar' => 'archive',
        '7z' => 'archive',
        'tar' => 'archive',
        'gz' => 'archive',
        'bz2' => 'archive',
        'exe' => 'app',
        'msi' => 'app',
        'dmg' => 'app',
        'pkg' => 'app',
        'apk' => 'app',
        'deb' => 'app',
        'rpm' => 'app',
        'doc' => 'doc',
        'docx' => 'doc',
        'xls' => 'doc',
        'xlsx' => 'doc',
        'ppt' => 'doc',
        'pptx' => 'doc',
        'csv' => 'doc',
        'txt' => 'text',
        'md' => 'text',
        'json' => 'text',
        'xml' => 'text',
        'yml' => 'text',
        'yaml' => 'text',
        'log' => 'text',
        'sql' => 'text',
        'jpg' => 'media',
        'jpeg' => 'media',
        'png' => 'media',
        'gif' => 'media',
        'webp' => 'media',
        'svg' => 'media',
        'mp3' => 'media',
        'mp4' => 'media',
    ];

    /**
     * 出于安全考虑禁止上传的服务端可执行脚本后缀。
     * 文件统一存放于非公开目录并通过控制器以附件形式下发，
     * 这里再做一层兜底，避免存储目录被误暴露时被直接执行。
     */
    public const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'pht', 'phar',
        'cgi', 'pl', 'py', 'sh', 'bash', 'asp', 'aspx', 'jsp', 'htaccess', 'htpasswd',
    ];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'cover_image',
        'content',
        'source_type',
        'file_path',
        'original_name',
        'file_size',
        'size_label',
        'mime_type',
        'extension',
        'netdisk_provider',
        'netdisk_url',
        'netdisk_code',
        'netdisk_tip',
        'downloads',
        'status',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'downloads' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * 资源标签。
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $query) use ($term) {
            $query->where(function (Builder $query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('original_name', 'like', "%{$term}%");
            });
        });
    }

    /**
     * 仅查询带有指定标签的资源。
     */
    public function scopeWithTag(Builder $query, Tag|int $tag): Builder
    {
        $id = $tag instanceof Tag ? $tag->getKey() : $tag;

        return $query->whereHas('tags', fn (Builder $query) => $query->whereKey($id));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /**
     * 是否为网盘资源。
     */
    public function isNetdisk(): bool
    {
        return $this->source_type === 'netdisk';
    }

    /**
     * 是否有本地文件可下载。
     */
    public function hasLocalFile(): bool
    {
        return filled($this->file_path);
    }

    /**
     * 是否可以直接在浏览器里查看的 PDF 文件。
     */
    public function isPdf(): bool
    {
        return ! $this->isNetdisk()
            && strtolower((string) $this->extension) === 'pdf'
            && $this->hasLocalFile();
    }

    public function sourceLabel(): string
    {
        return self::SOURCE_TYPES[$this->source_type] ?? '未知来源';
    }

    /**
     * 网盘名称。
     */
    public function providerLabel(): string
    {
        if (! $this->isNetdisk()) {
            return '本站直链';
        }

        return self::NETDISK_PROVIDERS[$this->netdisk_provider] ?? '其他网盘';
    }

    /**
     * 文件类型分组键。
     */
    public function typeKey(): string
    {
        if ($this->isNetdisk()) {
            return 'netdisk';
        }

        return self::EXTENSION_TYPES[strtolower((string) $this->extension)] ?? 'other';
    }

    public function typeLabel(): string
    {
        return self::TYPE_GROUPS[$this->typeKey()] ?? '其他文件';
    }

    /**
     * 卡片上的文字图标。
     */
    public function iconLabel(): string
    {
        if ($this->isNetdisk()) {
            return '网盘';
        }

        $extension = strtoupper((string) $this->extension);

        return $extension === '' ? 'FILE' : mb_substr($extension, 0, 4);
    }

    /**
     * 可读的文件大小。
     */
    public function humanSize(): string
    {
        $bytes = max(0, (int) $this->file_size);

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        if ($bytes < 1024 * 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        if ($bytes < 1024 * 1024 * 1024) {
            return round($bytes / 1024 / 1024, 2).' MB';
        }

        return round($bytes / 1024 / 1024 / 1024, 2).' GB';
    }

    /**
     * 展示用的大小：本地文件自动换算，网盘资源使用手填的说明。
     */
    public function sizeText(): string
    {
        if ($this->isNetdisk()) {
            return filled($this->size_label) ? (string) $this->size_label : '以网盘为准';
        }

        return $this->humanSize();
    }

    /**
     * 封面图地址：兼容 public 站内路径、上传文件路径与外部链接。
     */
    public function coverUrl(): ?string
    {
        if (blank($this->cover_image)) {
            return null;
        }

        if (Str::startsWith($this->cover_image, ['http://', 'https://', '//', '/'])) {
            return $this->cover_image;
        }

        return Storage::disk('public')->url($this->cover_image);
    }

    /**
     * 前台详情页地址。
     */
    public function detailUrl(): string
    {
        return route('resources.show', $this);
    }

    /**
     * 前台下载地址。
     */
    public function downloadUrl(): string
    {
        return route('resources.download', $this);
    }

    /**
     * 按类型分组筛选。
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        if ($type === 'netdisk') {
            return $query->where('source_type', 'netdisk');
        }

        return $query->where('source_type', 'file')
            ->whereIn('extension', self::extensionsForType($type));
    }

    /**
     * 某个分组下的全部后缀。
     *
     * @return array<int, string>
     */
    public static function extensionsForType(string $type): array
    {
        return array_keys(array_filter(
            self::EXTENSION_TYPES,
            fn (string $group) => $group === $type,
        ));
    }

    /**
     * 各分组的已发布资源数量。
     *
     * @return array<string, int>
     */
    public static function typeCounts(): array
    {
        $counts = [];

        foreach (self::query()->published()->get(['id', 'extension', 'source_type']) as $resource) {
            $key = $resource->typeKey();
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }
}
