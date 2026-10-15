<?php

namespace App\Models;

use App\Models\Concerns\ClearsNavCache;
use App\Models\Concerns\RendersContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    use ClearsNavCache;
    use HasFactory;
    use RendersContent;

    /**
     * 可用状态。
     */
    public const STATUSES = [
        'published' => '已发布',
        'draft' => '草稿',
    ];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'content',
        'status',
        'show_in_nav',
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
            'show_in_nav' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * 已发布的单页。
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * 前台导航中的单页。
     */
    public function scopeInNav(Builder $query): Builder
    {
        return $query->published()
            ->where('show_in_nav', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * 前台单页列表排序。
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
