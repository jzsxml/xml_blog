<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * 收藏夹：常看的网站、文档与工具链接，支持标签筛选。
 */
class Bookmark extends Model
{
    use HasFactory;

    /**
     * 可用状态。
     */
    public const STATUSES = [
        'published' => '已发布',
        'draft' => '已隐藏',
    ];

    /**
     * 无自定义图标时的候选底色：按域名取色，保证同一站点的颜色稳定。
     */
    private const COLORS = [
        'from-indigo-500 to-violet-500',
        'from-sky-500 to-blue-500',
        'from-emerald-500 to-teal-500',
        'from-amber-500 to-orange-500',
        'from-rose-500 to-pink-500',
        'from-cyan-500 to-sky-500',
        'from-fuchsia-500 to-purple-500',
        'from-slate-500 to-slate-700',
    ];

    protected $fillable = [
        'title',
        'url',
        'description',
        'icon',
        'clicks',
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
            'clicks' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * 收藏所属标签。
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

    /**
     * 关键词搜索标题、简介与网址。
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $query) use ($term) {
            $query->where(function (Builder $query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('url', 'like', "%{$term}%");
            });
        });
    }

    /**
     * 仅查询带有指定标签的收藏。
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
     * 展示用域名（去掉 www. 前缀）。
     */
    public function host(): string
    {
        $host = (string) parse_url((string) $this->url, PHP_URL_HOST);

        return $host === '' ? (string) $this->url : (string) preg_replace('/^www\./i', '', $host);
    }

    /**
     * 卡片上的文字图标：自定义字符优先，否则取域名首字母。
     */
    public function iconLabel(): string
    {
        if (filled($this->icon)) {
            return (string) $this->icon;
        }

        $label = mb_strtoupper(mb_substr($this->host(), 0, 1));

        return $label !== '' ? $label : '★';
    }

    /**
     * 图标底色（按域名稳定取色）。
     */
    public function iconColor(): string
    {
        return self::COLORS[abs(crc32($this->host())) % count(self::COLORS)];
    }

    /**
     * 跳转地址：先记录一次点击，再跳到外部站点。
     */
    public function goUrl(): string
    {
        return route('bookmarks.go', $this);
    }
}
