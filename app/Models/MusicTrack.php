<?php

namespace App\Models;

use App\Models\Concerns\ClearsNavCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * 音乐盒曲目：音频文件存在私有磁盘，通过路由输出（支持 Range，可拖动进度条）。
 */
class MusicTrack extends Model
{
    use ClearsNavCache;
    use HasFactory;

    /**
     * 允许上传的音频扩展名。
     */
    public const AUDIO_EXTENSIONS = ['mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'flac'];

    /**
     * 扩展名 → 响应 Content-Type。
     */
    public const AUDIO_MIME_TYPES = [
        'mp3' => 'audio/mpeg',
        'm4a' => 'audio/mp4',
        'aac' => 'audio/aac',
        'wav' => 'audio/wav',
        'ogg' => 'audio/ogg',
        'oga' => 'audio/ogg',
        'opus' => 'audio/ogg',
        'flac' => 'audio/flac',
    ];

    /**
     * 封面上传目录（本地磁盘内）。
     */
    public const COVER_DIRECTORY = 'covers';

    /**
     * 音频上传目录（本地磁盘内）。
     */
    public const AUDIO_DIRECTORY = 'music';

    protected $fillable = [
        'title',
        'artist',
        'audio',
        'cover',
        'original_name',
        'file_size',
        'mime_type',
        'duration',
        'description',
        'tags',
        'play_count',
        'is_published',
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
            'is_published' => 'boolean',
            'sort_order' => 'integer',
            'duration' => 'integer',
            'file_size' => 'integer',
            'play_count' => 'integer',
            'tags' => 'array',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isPublished(): bool
    {
        return (bool) $this->is_published;
    }

    /**
     * 音频是否为外链地址。
     */
    public function hasExternalAudio(): bool
    {
        return (bool) preg_match('#^https?://#i', (string) $this->audio);
    }

    /**
     * 是否已上传本地音频文件。
     */
    public function hasLocalAudio(): bool
    {
        return ! $this->hasExternalAudio() && filled($this->audio);
    }

    public function hasLocalCover(): bool
    {
        return filled($this->cover) && ! preg_match('#^https?://#i', (string) $this->cover);
    }

    /**
     * 播放地址：本地文件走本站路由（带 Range 支持），外链直接返回原地址。
     */
    public function audioUrl(): string
    {
        if ($this->hasExternalAudio()) {
            return (string) $this->audio;
        }

        return route('music.audio', $this);
    }

    /**
     * 封面地址（未设置时返回空字符串）。
     */
    public function coverUrl(): string
    {
        if (blank($this->cover)) {
            return '';
        }

        return $this->hasLocalCover() ? route('music.cover', $this) : (string) $this->cover;
    }

    /**
     * 音频文件的绝对路径（本地文件）。
     */
    public function audioPath(): string
    {
        return Storage::disk('local')->path((string) $this->audio);
    }

    public function coverPath(): string
    {
        return Storage::disk('local')->path((string) $this->cover);
    }

    /**
     * 音频响应的 Content-Type。
     */
    public function audioMimeType(): string
    {
        if (filled($this->mime_type)) {
            return (string) $this->mime_type;
        }

        $extension = strtolower(pathinfo((string) $this->audio, PATHINFO_EXTENSION));

        return self::AUDIO_MIME_TYPES[$extension] ?? 'audio/mpeg';
    }

    public function humanSize(): string
    {
        $size = (int) $this->file_size;

        if ($size <= 0) {
            return '—';
        }

        $units = ['B', 'KB', 'MB', 'GB'];
        $index = 0;

        while ($size >= 1024 && $index < count($units) - 1) {
            $size /= 1024;
            $index++;
        }

        return round($size, $index === 0 ? 0 : 1).' '.$units[$index];
    }

    /**
     * 标签数组（去空白、去重、去空串）。
     *
     * @return array<int, string>
     */
    public function tagsArray(): array
    {
        return collect((array) $this->tags)
            ->map(fn ($tag) => trim((string) $tag))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * 播放量的人性化显示：不足一万显示原数字，否则用「万 / 亿」。
     */
    public function playCountText(): string
    {
        $count = (int) $this->play_count;

        if ($count < 10000) {
            return (string) $count;
        }

        if ($count < 100000000) {
            $value = round($count / 10000, 1);

            return ($value === (float) (int) $value ? (string) (int) $value : number_format($value, 1)).'万';
        }

        $value = round($count / 100000000, 1);

        return ($value === (float) (int) $value ? (string) (int) $value : number_format($value, 1)).'亿';
    }

    /**
     * 全部已发布曲目的标签频次统计（供前台筛选标签）。
     *
     * @return array<string, int>
     */
    public static function tagCounts(): array
    {
        $counts = [];

        foreach (static::query()->published()->pluck('tags') as $tags) {
            foreach (collect((array) $tags)->map(fn ($tag) => trim((string) $tag))->filter() as $tag) {
                $counts[$tag] = ($counts[$tag] ?? 0) + 1;
            }
        }

        arsort($counts);

        return $counts;
    }

    /**
     * 秒 → 时:分:秒。
     */
    public function durationText(): string
    {
        $seconds = max(0, (int) $this->duration);

        if ($seconds === 0) {
            return '';
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rest = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $rest)
            : sprintf('%d:%02d', $minutes, $rest);
    }

    /**
     * 删除已上传的本地文件。
     */
    public function deleteFiles(): void
    {
        $disk = Storage::disk('local');

        foreach ([$this->audio, $this->cover] as $path) {
            if (filled($path) && ! preg_match('#^https?://#i', (string) $path)) {
                $disk->delete((string) $path);
            }
        }
    }

    /**
     * 传给前端播放器的数据结构。
     *
     * @return array<string, mixed>
     */
    public function toPlayerArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist' => (string) $this->artist,
            'cover' => $this->coverUrl(),
            'src' => $this->audioUrl(),
            'play_url' => route('music.play', $this),
            'duration' => (int) $this->duration,
            'duration_text' => $this->durationText(),
        ];
    }

    /**
     * 前台播放列表（已发布，按排序）。
     *
     * @return array<int, array<string, mixed>>
     */
    public static function playlist(): array
    {
        // 播放器只需要这几个字段，不 select description/tags 等，缩小缓存与内存占用
        return static::query()
            ->published()
            ->ordered()
            ->get(['id', 'title', 'artist', 'cover', 'audio', 'duration'])
            ->map(fn (MusicTrack $track) => $track->toPlayerArray())
            ->all();
    }
}
