<?php

namespace App\Models;

use App\Models\Concerns\ClearsNavCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Overtrue\Pinyin\Pinyin;

class Tag extends Model
{
    use ClearsNavCache;
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * 标签下的文章。
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    /**
     * 标签下的资源。
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class);
    }

    /**
     * 标签下的收藏。
     */
    public function bookmarks(): BelongsToMany
    {
        return $this->belongsToMany(Bookmark::class);
    }

    /**
     * 生成标签标识：优先英文转写，中文回退到拼音。
     */
    public static function makeSlug(string $name): string
    {
        $slug = Str::slug($name);

        if ($slug === '') {
            $slug = Str::slug(Pinyin::permalink($name));
        }

        return $slug !== '' ? $slug : 'tag-'.substr(md5($name), 0, 8);
    }

    /**
     * 解析逗号分隔的标签输入，返回标签 ID 列表（不存在的标签会自动创建）。
     *
     * @return array<int, int>
     */
    public static function resolveIds(?string $input): array
    {
        $names = preg_split('/[,，\n]+/u', (string) $input, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $ids = [];

        foreach ($names as $name) {
            $name = trim($name);

            if ($name === '') {
                continue;
            }

            $name = mb_substr($name, 0, 50);
            $tag = static::where('name', $name)->first();

            if ($tag === null) {
                $tag = static::create([
                    'name' => $name,
                    'slug' => static::uniqueSlug(static::makeSlug($name)),
                ]);
            }

            $ids[] = $tag->id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * 标签选择提示串，用于后台输入框的 datalist。
     *
     * @return array<int, string>
     */
    public static function nameList(): array
    {
        return static::query()->orderBy('name')->pluck('name')->all();
    }

    /**
     * 前台标签云：仅保留有已发布文章的标签，按文章数排序。
     *
     * @return Collection<int, Tag>
     */
    public static function cloud(int $limit = 20)
    {
        return static::query()
            ->withCount(['posts' => fn (Builder $query) => $query->published()])
            ->get()
            ->filter(fn (Tag $tag) => $tag->posts_count > 0)
            ->sortByDesc('posts_count')
            ->take($limit)
            ->values();
    }

    /**
     * 前台资源筛选用的标签：仅保留有已发布资源的标签，按资源数排序。
     *
     * @return Collection<int, Tag>
     */
    public static function resourceCloud()
    {
        return static::query()
            ->whereHas('resources', fn (Builder $query) => $query->published())
            ->withCount(['resources' => fn (Builder $query) => $query->published()])
            ->orderByDesc('resources_count')
            ->orderBy('name')
            ->get();
    }

    /**
     * 前台收藏夹筛选用的标签：仅保留有已发布收藏的标签，按收藏数排序。
     *
     * @return Collection<int, Tag>
     */
    public static function bookmarkCloud()
    {
        return static::query()
            ->whereHas('bookmarks', fn (Builder $query) => $query->published())
            ->withCount(['bookmarks' => fn (Builder $query) => $query->published()])
            ->orderByDesc('bookmarks_count')
            ->orderBy('name')
            ->get();
    }

    public static function uniqueSlug(string $slug, ?int $ignoreId = null): string
    {
        $base = $slug;
        $index = 2;

        while (static::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$index++;
        }

        return $slug;
    }
}
