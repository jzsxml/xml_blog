<?php

namespace App\Models;

use App\Models\Concerns\ClearsNavCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * 热榜平台：百度热榜、知乎热榜、抖音热榜、B 站热榜等。
 *
 * 榜单由 hot:fetch 定时/手动采集写入；后台亦可手工维护条目。
 * items.external_id + fetched_at 用于采集幂等与「更新于」展示。
 */
class HotPlatform extends Model
{
    use ClearsNavCache;
    use HasFactory;

    /**
     * 可选的图标底色（后台下拉选择，前台直接当作 Tailwind 渐变类使用）。
     */
    public const COLORS = [
        'from-blue-500 to-indigo-500' => '蓝紫',
        'from-sky-500 to-cyan-500' => '天青',
        'from-indigo-500 to-violet-500' => '靛紫',
        'from-rose-500 to-orange-500' => '玫橙',
        'from-fuchsia-500 to-pink-500' => '紫粉',
        'from-emerald-500 to-teal-500' => '翠绿',
        'from-amber-500 to-orange-500' => '琥珀',
        'from-slate-500 to-slate-700' => '石墨',
    ];

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'color',
        'source_url',
        'description',
        'is_enabled',
        'sort_order',
        'synced_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
            'synced_at' => 'datetime',
        ];
    }

    /**
     * 榜单条目（按排名）。
     */
    public function items(): HasMany
    {
        return $this->hasMany(HotItem::class, 'platform_id')->ranked();
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * 图标底色，未设置时回落到靛紫。
     */
    public function colorClass(): string
    {
        return filled($this->color) ? (string) $this->color : 'from-indigo-500 to-violet-500';
    }

    /**
     * 平台卡片上的文字图标：自定义字符优先，否则取名称首字。
     */
    public function iconLabel(): string
    {
        if (filled($this->icon)) {
            return (string) $this->icon;
        }

        return mb_substr((string) $this->name, 0, 1);
    }

    /**
     * 前台榜单页地址。
     */
    public function url(): string
    {
        return route('hot.show', $this);
    }

    /**
     * 已发布条目的最后更新时间（用于「更新于」展示）。
     */
    public function lastUpdatedAt(): ?Carbon
    {
        return $this->synced_at
            ?? $this->items()->max('fetched_at')
            ?? $this->updated_at;
    }
}
