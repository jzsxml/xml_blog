<?php

namespace App\Models;

use App\Models\Concerns\ClearsNavCache;
use App\Models\Concerns\RendersContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Post extends Model
{
    use ClearsNavCache;
    use HasFactory;
    use RendersContent;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'excerpt',
        'content',
        'cover_image',
        'status',
        'published_at',
        'views',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'views' => 'integer',
        ];
    }

    /**
     * 文章所属分类。
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * 文章作者。
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 文章标签。
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * 封面图地址：兼容上传的文件路径与外部链接。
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
     * 仅查询指定分类（可包含子分类）下的文章。
     *
     * @param  array<int, int>  $categoryIds
     */
    public function scopeInCategories(Builder $query, array $categoryIds): Builder
    {
        return $query->whereIn('category_id', $categoryIds);
    }

    /**
     * 仅查询带有指定标签的文章。
     */
    public function scopeWithTag(Builder $query, Tag|int $tag): Builder
    {
        $id = $tag instanceof Tag ? $tag->getKey() : $tag;

        return $query->whereHas('tags', fn (Builder $query) => $query->whereKey($id));
    }

    /**
     * 仅查询已发布且发布时间已到的文章。
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'scheduled'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * 等待定时发布的文章。
     */
    public function scopeScheduledPending(Builder $query): Builder
    {
        return $query->where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '>', now());
    }

    /**
     * 关键词搜索标题、摘要与正文。
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $query) use ($term) {
            $query->where(function (Builder $query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('excerpt', 'like', "%{$term}%")
                    ->orWhere('content', 'like', "%{$term}%");
            });
        });
    }

    /**
     * 是否为已发布状态。
     */
    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at !== null;
    }

    /**
     * 已设定未来发布时间、尚未在站点展示。
     */
    public function isScheduledPending(): bool
    {
        return $this->status === 'scheduled'
            && $this->published_at !== null
            && $this->published_at->isFuture();
    }

    /**
     * 当前访客在前台是否可见（含已到点的定时文）。
     */
    public function isVisibleOnSite(): bool
    {
        if ($this->published_at === null || $this->published_at->isFuture()) {
            return false;
        }

        return in_array($this->status, ['published', 'scheduled'], true);
    }
}
