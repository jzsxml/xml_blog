<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * 热榜条目：某个平台榜单上的一条内容。
 */
class HotItem extends Model
{
    use HasFactory;

    /**
     * 常见的热度标签（后台可选填）。
     */
    public const LABELS = [
        '热' => '热',
        '新' => '新',
        '沸' => '沸',
        '荐' => '荐',
        '商' => '商',
    ];

    protected $fillable = [
        'platform_id',
        'rank',
        'title',
        'url',
        'hot_value',
        'label',
        'description',
        'external_id',
        'fetched_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'fetched_at' => 'datetime',
        ];
    }

    /**
     * 所属平台。
     */
    public function platform(): BelongsTo
    {
        return $this->belongsTo(HotPlatform::class, 'platform_id');
    }

    public function scopeRanked(Builder $query): Builder
    {
        return $query->orderBy('rank')->orderBy('id');
    }

    /**
     * 关键词搜索标题与摘要。
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $query) use ($term) {
            $query->where(function (Builder $query) use ($term) {
                $query->where('title', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        });
    }

    /**
     * 排名徽章配色。
     */
    public function rankClass(): string
    {
        return match ($this->rank) {
            1 => 'bg-rose-500 text-white',
            2 => 'bg-orange-500 text-white',
            3 => 'bg-amber-400 text-white',
            default => 'bg-slate-100 text-slate-500',
        };
    }

    /**
     * 热度标签配色。
     */
    public function labelClass(): string
    {
        return match ($this->label) {
            '沸' => 'bg-rose-50 text-rose-600',
            '热' => 'bg-orange-50 text-orange-600',
            '新' => 'bg-emerald-50 text-emerald-600',
            '荐' => 'bg-indigo-50 text-indigo-600',
            '商' => 'bg-amber-50 text-amber-600',
            default => 'bg-slate-100 text-slate-500',
        };
    }

    /**
     * 热度值展示文本。
     */
    public function hotValueText(): string
    {
        return filled($this->hot_value) ? (string) $this->hot_value : '—';
    }
}
