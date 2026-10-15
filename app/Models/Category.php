<?php

namespace App\Models;

use App\Models\Concerns\ClearsNavCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Category extends Model
{
    use ClearsNavCache;
    use HasFactory;

    /**
     * 层级过深时的保护阈值。
     */
    public const MAX_DEPTH = 8;

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
    ];

    /**
     * 父分类。
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * 子分类。
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    /**
     * 该分类下的全部文章。
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * 顶级分类。
     */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * 是否为顶级分类。
     */
    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * 含自身与全部后代分类的 ID。
     *
     * @return array<int, int>
     */
    public function descendantIds(): array
    {
        $ids = [$this->id];

        foreach ($this->children as $child) {
            $ids = array_merge($ids, $child->descendantIds());
        }

        return $ids;
    }

    /**
     * 从顶级到直接父级的祖先链。
     */
    public function ancestors(): Collection
    {
        $chain = collect();
        $node = $this->parent;
        $guard = 0;

        while ($node !== null && $guard < self::MAX_DEPTH) {
            $chain->prepend($node);
            $node = $node->parent;
            $guard++;
        }

        return $chain;
    }

    /**
     * 分类层级（父在前），用于后台列表与下拉选项。
     *
     * 每个节点为 ['category' => Category, 'depth' => int, 'posts_total' => int]，
     * posts_total 表示含子分类在内的文章数。
     */
    public static function tree(): Collection
    {
        $all = static::query()->withCount(['posts', 'children'])->orderBy('name')->get();
        $grouped = $all->groupBy(fn (Category $category) => $category->parent_id ?? 0);
        $visited = [];
        $nodes = collect();

        $walk = function (int $parentId, int $depth) use (&$walk, $grouped, &$visited, &$nodes) {
            foreach ($grouped[$parentId] ?? [] as $category) {
                // 防止异常数据形成环导致无限递归
                if (isset($visited[$category->id])) {
                    continue;
                }

                $visited[$category->id] = true;
                $nodes->push(['category' => $category, 'depth' => $depth]);

                if ($depth < self::MAX_DEPTH) {
                    $walk((int) $category->id, $depth + 1);
                }
            }
        };

        $walk(0, 0);

        // 自底向上累计子树文章数
        $totals = [];

        foreach ($nodes->reverse() as $node) {
            $category = $node['category'];
            $total = (int) $category->posts_count + ($totals[$category->id] ?? 0);
            $totals[$category->id] = $total;

            if ($category->parent_id !== null) {
                $totals[$category->parent_id] = ($totals[$category->parent_id] ?? 0) + $total;
            }
        }

        return $nodes->map(fn (array $node) => [
            'category' => $node['category'],
            'depth' => $node['depth'],
            'posts_total' => $totals[$node['category']->id] ?? 0,
        ]);
    }

    /**
     * 顶级分类（含子树文章数），用于前台筛选。
     */
    public static function rootsWithCounts(): Collection
    {
        return static::tree()
            ->filter(fn (array $node) => $node['depth'] === 0)
            ->values();
    }

    /**
     * 校验父级选择是否合法：
     * 父级必须存在，且不能是当前分类自己或自己的后代（否则会形成环）。
     */
    public static function isValidParent(?int $parentId, ?int $categoryId = null): bool
    {
        if ($parentId === null) {
            return true;
        }

        if (! static::query()->whereKey($parentId)->exists()) {
            return false;
        }

        if ($categoryId === null) {
            return true;
        }

        $category = static::query()->find($categoryId);

        if ($category === null) {
            return true;
        }

        // descendantIds() 含自身，因此这一句同时挡住了“选自己”
        return ! in_array($parentId, $category->descendantIds(), true);
    }
}
