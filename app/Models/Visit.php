<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * 访客记录：前台页面访问的 IP、归属地与基础客户端信息。
 */
class Visit extends Model
{
    /**
     * 访问来源：前台访客。
     */
    public const AREA_FRONT = 'front';

    /**
     * 访问来源：后台登录与操作。
     */
    public const AREA_ADMIN = 'admin';

    protected $fillable = [
        'ip',
        'scope',
        'country',
        'province',
        'city',
        'isp',
        'area',
        'method',
        'path',
        'referer',
        'user_agent',
        'is_bot',
        'user_id',
        'visited_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_bot' => 'boolean',
            'visited_at' => 'datetime',
        ];
    }

    /**
     * 对应的登录用户（未登录为空）。
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 关键词搜索 IP、路径、归属地与客户端。
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $query) use ($term) {
            $query->where(function (Builder $query) use ($term) {
                $query->where('ip', 'like', "%{$term}%")
                    ->orWhere('path', 'like', "%{$term}%")
                    ->orWhere('country', 'like', "%{$term}%")
                    ->orWhere('province', 'like', "%{$term}%")
                    ->orWhere('city', 'like', "%{$term}%")
                    ->orWhere('isp', 'like', "%{$term}%")
                    ->orWhere('user_agent', 'like', "%{$term}%");
            });
        });
    }

    /**
     * 来源展示文本：前台访客 / 后台操作。
     */
    public function areaLabel(): string
    {
        return $this->area === self::AREA_ADMIN ? '后台' : '前台';
    }

    /**
     * 操作类型展示文本：浏览 / 提交 / 修改 / 删除。
     */
    public function methodLabel(): string
    {
        return match (strtoupper((string) $this->method)) {
            'GET', 'HEAD', '' => '浏览',
            'POST' => '提交',
            'PUT', 'PATCH' => '修改',
            'DELETE' => '删除',
            default => strtoupper((string) $this->method),
        };
    }

    /**
     * 归属地展示文本：国家 · 省 · 市，无归属地时回落到地址类型。
     */
    public function locationText(): string
    {
        $parts = array_filter(
            [$this->country, $this->province, $this->city],
            fn (?string $value) => filled($value),
        );

        if ($parts === []) {
            return $this->scope ?: '未知';
        }

        return implode(' · ', $parts);
    }

    /**
     * 是否为爬虫 / 脚本请求。
     */
    public static function isBotAgent(?string $agent): bool
    {
        if (blank($agent)) {
            return false;
        }

        return (bool) preg_match(
            '/bot|spider|crawler|crawl|slurp|bingpreview|facebookexternalhit|python-requests|curl|wget|headlesschrome|phantomjs|monitor|uptime/i',
            (string) $agent,
        );
    }

    /**
     * 设备类型。
     */
    public function deviceLabel(): string
    {
        $agent = (string) $this->user_agent;

        if ($this->is_bot) {
            return '爬虫';
        }

        if ($agent === '') {
            return '未知';
        }

        return match (true) {
            (bool) preg_match('/ipad|tablet|kindle|playbook|silk/i', $agent) => '平板',
            (bool) preg_match('/mobile|iphone|ipod|android|micromessenger|windows phone/i', $agent) => '移动端',
            default => '桌面端',
        };
    }

    /**
     * 浏览器名称。
     */
    public function browserLabel(): string
    {
        $agent = (string) $this->user_agent;

        return match (true) {
            $agent === '' => '未知',
            str_contains($agent, 'MicroMessenger') => '微信内置',
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/'), str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => '其他',
        };
    }

    /**
     * 操作系统。
     */
    public function osLabel(): string
    {
        $agent = (string) $this->user_agent;

        return match (true) {
            $agent === '' => '未知',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad'), str_contains($agent, 'iOS') => 'iOS',
            str_contains($agent, 'Mac OS X'), str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => '其他',
        };
    }

    /**
     * 来源站点域名。
     */
    public function refererHost(): ?string
    {
        $host = parse_url((string) $this->referer, PHP_URL_HOST);

        return filled($host) ? (string) $host : null;
    }

    /**
     * 顶部概览统计。
     *
     * @return array<string, int>
     */
    public static function summary(): array
    {
        $today = today();

        return [
            'total' => static::query()->count(),
            'today' => static::query()->where('visited_at', '>=', $today)->count(),
            'uniqueIps' => static::query()->distinct()->count('ip'),
            'todayUniqueIps' => static::query()->where('visited_at', '>=', $today)->distinct()->count('ip'),
            'countries' => static::query()->whereNotNull('country')->distinct()->count('country'),
            'bots' => static::query()->where('is_bot', true)->count(),
            'admin' => static::query()->where('area', self::AREA_ADMIN)->count(),
        ];
    }

    /**
     * 访问量最高的国家 / 地区。
     *
     * @return Collection<int, Visit>
     */
    public static function topCountries(int $limit = 8)
    {
        return static::query()
            ->selectRaw('country, count(*) as visits, count(distinct ip) as ips')
            ->whereNotNull('country')
            ->groupBy('country')
            ->orderByDesc('visits')
            ->limit($limit)
            ->get();
    }

    /**
     * 国家筛选下拉选项。
     *
     * @return Collection<int, string>
     */
    public static function countryOptions()
    {
        return static::query()
            ->whereNotNull('country')
            ->distinct()
            ->orderBy('country')
            ->pluck('country');
    }
}
