<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * 区块：存放广告代码、统计脚本、公告等可复用片段。
 */
class Block extends Model
{
    use HasFactory;

    /**
     * 可插入的位置，与前台模板中的插槽一一对应。
     */
    public const POSITIONS = [
        'site_top' => '全站顶部',
        'site_footer' => '全站页脚',
        'home_bottom' => '首页列表底部',
        'home_sidebar' => '首页侧栏',
        'post_top' => '文章顶部',
        'post_bottom' => '文章底部',
        'post_sidebar' => '文章侧栏',
        'page_bottom' => '单页底部',
        'tools_top' => '工具页顶部',
    ];

    /**
     * 区块内容类型。
     */
    public const TYPES = [
        'html' => 'HTML / 广告代码',
        'text' => '纯文本（自动转义）',
    ];

    /**
     * 缓存时间（分钟）。
     */
    public const CACHE_MINUTES = 10;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'position',
        'content',
        'description',
        'is_enabled',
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
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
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
     * 输出区块内容：html 原样输出，text 转义并保留换行。
     */
    public function toHtml(): string
    {
        $content = $this->type === 'text'
            ? nl2br(e((string) $this->content))
            : (string) $this->content;

        return sprintf('<div class="block-item" data-block="%s">%s</div>', e($this->slug), $content);
    }

    /**
     * 按位置渲染全部启用区块。
     *
     * 这里缓存的是渲染后的 HTML 字符串：Eloquent 集合不适合直接放入缓存，
     * 反序列化时可能因类未加载而失败。
     */
    public static function renderPosition(?string $position): string
    {
        if ($position === null || ! array_key_exists($position, self::POSITIONS)) {
            return '';
        }

        return (string) Cache::remember(
            self::cacheKey($position),
            now()->addMinutes(self::CACHE_MINUTES),
            fn () => self::query()
                ->enabled()
                ->where('position', $position)
                ->ordered()
                ->get()
                ->map(fn (Block $block) => $block->toHtml())
                ->implode(''),
        );
    }

    /**
     * 按标识渲染单个区块，可在模板中使用 @block('标识')。
     */
    public static function renderSlug(?string $slug): string
    {
        if ($slug === null || $slug === '') {
            return '';
        }

        return (string) Cache::remember(
            self::cacheKey('slug:'.$slug),
            now()->addMinutes(self::CACHE_MINUTES),
            fn () => self::query()->enabled()->where('slug', $slug)->first()?->toHtml() ?? '',
        );
    }

    /**
     * 清空区块缓存，后台改动后调用。
     *
     * @param  iterable<int, string>|null  $slugs  额外需要清理的标识（例如修改或删除前的旧标识）
     */
    public static function flushCache(?iterable $slugs = null): void
    {
        foreach (array_keys(self::POSITIONS) as $position) {
            Cache::forget(self::cacheKey($position));
        }

        $keys = $slugs ?? self::query()->pluck('slug');

        foreach ($keys as $slug) {
            Cache::forget(self::cacheKey('slug:'.$slug));
        }
    }

    protected static function cacheKey(string $suffix): string
    {
        return "blocks:{$suffix}";
    }
}
