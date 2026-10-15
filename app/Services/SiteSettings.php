<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * 网站配置读写。
 *
 * 字段定义与默认值放在 config/site.php，值保存在 settings 表；
 * 读取走缓存（后台保存后自动清缓存），单个请求内只解析一次。
 */
class SiteSettings
{
    /**
     * 缓存键。
     */
    public const CACHE_KEY = 'site-settings:all';

    /**
     * 运行状态。
     */
    public const STATUSES = [
        'open' => '正常开放',
        'maintenance' => '维护中',
        'closed' => '已关闭',
    ];

    /**
     * 单次请求内的解析结果。
     *
     * @var array<string, mixed>|null
     */
    protected static ?array $resolved = null;

    /**
     * 分组字段定义。
     *
     * @return array<string, array<string, mixed>>
     */
    public static function groups(): array
    {
        return (array) config('site.groups', []);
    }

    /**
     * 扁平化的字段定义。
     *
     * @return array<string, array<string, mixed>>
     */
    public static function fields(): array
    {
        $fields = [];

        foreach (static::groups() as $group) {
            foreach ((array) ($group['fields'] ?? []) as $key => $field) {
                $fields[$key] = $field;
            }
        }

        return $fields;
    }

    /**
     * 字段默认值。
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $defaults = [];

        foreach (static::fields() as $key => $field) {
            $defaults[$key] = $field['default'] ?? null;
        }

        return $defaults;
    }

    /**
     * 全部配置值（已合并默认值）。
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        if (static::$resolved !== null) {
            return static::$resolved;
        }

        return static::$resolved = Cache::rememberForever(self::CACHE_KEY, static function (): array {
            $values = static::defaults();

            try {
                $stored = Setting::query()->pluck('value', 'key')->all();
            } catch (Throwable) {
                // 例如尚未执行迁移：回落到默认值，不让整站因为配置表不可用而挂掉
                return $values;
            }

            foreach ($stored as $key => $value) {
                // 空值视为「未配置」，继续用默认值
                if ($value !== null && trim((string) $value) !== '') {
                    $values[$key] = $value;
                }
            }

            return $values;
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::all()[$key] ?? $default;
    }

    public static function bool(string $key): bool
    {
        return filter_var(static::get($key), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * 批量保存配置（只写入字段定义中存在的键，空值存为 null 以恢复默认）。
     *
     * @param  array<string, mixed>  $values
     */
    public static function put(array $values): void
    {
        $known = static::fields();

        foreach ($values as $key => $value) {
            if (! array_key_exists($key, $known)) {
                continue;
            }

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            }

            $value = is_string($value) ? trim($value) : $value;

            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => ($value === null || $value === '') ? null : (string) $value],
            );
        }

        static::flushCache();
    }

    /**
     * 清空缓存，后台保存后调用。
     */
    public static function flushCache(): void
    {
        static::$resolved = null;

        Cache::forget(self::CACHE_KEY);
    }

    /*
    |--------------------------------------------------------------------------
    | 图片素材
    |--------------------------------------------------------------------------
    */

    /**
     * 图片地址：外链原样返回，本站上传的走 site.media 路由输出。
     */
    public static function mediaUrl(?string $value): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $value) === 1) {
            return $value;
        }

        // 路径作为 query 参数，保证 URL 不以图片扩展名结尾，避免被 Nginx 静态规则拦截
        return route('site.media').'?path='.str_replace('%2F', '/', rawurlencode(ltrim($value, '/')));
    }

    /**
     * 是否为本站上传的图片（相对路径）。
     */
    public static function isLocalMedia(?string $value): bool
    {
        $value = trim((string) $value);

        return $value !== '' && preg_match('#^https?://#i', $value) !== 1;
    }

    /**
     * 删除本站上传的图片。
     */
    public static function deleteMedia(?string $value): void
    {
        if (! static::isLocalMedia($value)) {
            return;
        }

        Storage::disk('local')->delete(ltrim(trim((string) $value), '/'));
    }

    public static function logoUrl(): string
    {
        return static::mediaUrl((string) static::get('site_logo'));
    }

    public static function faviconUrl(): string
    {
        return static::mediaUrl((string) static::get('site_favicon'));
    }

    /*
    |--------------------------------------------------------------------------
    | 前台展示
    |--------------------------------------------------------------------------
    */

    /**
     * 打赏入口数据。
     *
     * @return array{enabled: bool, visible: bool, title: string, description: string, note: string, qrcodes: list<array{label: string, url: string}>}
     */
    public static function donation(): array
    {
        $qrcodes = [];

        foreach ([
            'donate_wechat_qr' => '微信',
            'donate_alipay_qr' => '支付宝',
        ] as $key => $label) {
            $url = static::mediaUrl((string) static::get($key));

            if ($url !== '') {
                $qrcodes[] = ['label' => $label, 'url' => $url];
            }
        }

        $enabled = static::bool('donate_enabled');

        return [
            'enabled' => $enabled,
            'visible' => $enabled && $qrcodes !== [],
            'title' => trim((string) static::get('donate_title')) ?: '赞赏支持',
            'description' => trim((string) static::get('donate_description')),
            'note' => trim((string) static::get('donate_note')),
            'qrcodes' => $qrcodes,
        ];
    }

    /**
     * VIP 视频解析接口列表。
     *
     * 后台按「每行一个接口」维护，格式为「接口名称|地址前缀」：
     *  - 只填一个值时（没有竖线）把它当作地址前缀，名称回落到域名；
     *  - 以 # 开头的行视为注释忽略；
     *  - 返回的顺序即前台下拉框的顺序，下标作为接口标识。
     *
     * @return list<array{name: string, prefix: string}>
     */
    public static function vipVideoInterfaces(): array
    {
        $raw = (string) static::get('vip_video_interfaces');
        $interfaces = [];

        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            [$name, $prefix] = array_pad(explode('|', $line, 2), 2, '');
            $name = trim($name);
            $prefix = trim($prefix);

            // 只写了一个值：当作地址前缀，名称用域名代替
            if ($prefix === '') {
                $prefix = $name;
                $name = '';
            }

            if ($prefix === '') {
                continue;
            }

            if ($name === '') {
                $name = (string) (parse_url($prefix, PHP_URL_HOST) ?: '接口');
            }

            $interfaces[] = ['name' => $name, 'prefix' => $prefix];
        }

        return $interfaces;
    }

    /**
     * 首页资料卡数据：头像、昵称、签名与社交链接。
     *
     * 社交链接由后台按「图标|名称|地址」每行一条维护：
     *  - 三段：图标、名称、地址；
     *  - 两段：名称、地址（图标按 link 处理）；
     *  - 一段：只有地址（名称取域名）。
     * 非 http(s) / mailto 的地址会被丢弃，避免输出不可用链接。
     *
     * @return array{avatar: string, name: string, bio: string, links: list<array{icon: string, label: string, url: string}>}
     */
    public static function profile(): array
    {
        $links = [];

        foreach (preg_split('/\r\n|\r|\n/', (string) static::get('profile_links')) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));
            $icon = 'link';
            $label = '';

            if (count($parts) >= 3) {
                [$icon, $label, $url] = $parts;
            } elseif (count($parts) === 2) {
                [$label, $url] = $parts;
            } else {
                $url = $parts[0];
            }

            if (preg_match('#^(https?://|mailto:|/)#i', $url) !== 1) {
                // 只放行 http(s)、mailto 与站内绝对路径，挡掉 javascript: 之类
                continue;
            }

            if ($label === '') {
                // 没填名称时：站内路径用路径本身，外链用域名
                $label = str_starts_with($url, '/')
                    ? $url
                    : (string) (parse_url($url, PHP_URL_HOST) ?: '链接');
            }

            $links[] = [
                'icon' => $icon !== '' ? $icon : 'link',
                'label' => $label,
                'url' => $url,
            ];
        }

        return [
            'avatar' => static::mediaUrl((string) static::get('profile_avatar')),
            'name' => trim((string) static::get('profile_name')),
            'bio' => trim((string) static::get('profile_bio')),
            'links' => $links,
        ];
    }

    public static function siteName(): string
    {
        $name = trim((string) static::get('site_name'));

        return $name !== '' ? $name : (string) config('app.name');
    }

    /**
     * 站点标语（页脚与 SEO 描述兜底）。
     */
    public static function slogan(): string
    {
        return trim((string) static::get('site_slogan'));
    }

    /**
     * 组装浏览器标题：页面标题 + 标题后缀。
     */
    public static function pageTitle(?string $pageTitle = null): string
    {
        $name = static::siteName();
        $page = trim((string) $pageTitle);

        if ($page === '') {
            return $name;
        }

        $suffix = trim((string) static::get('seo_title_suffix'));

        if ($suffix === '') {
            $suffix = ' · '.$name;
        }

        return str_contains($page, $name) ? $page : $page.$suffix;
    }

    /**
     * meta description：页面描述 → 默认描述 → 站点标语。
     */
    public static function description(?string $pageDescription = null): string
    {
        $page = trim((string) $pageDescription);

        if ($page !== '') {
            return $page;
        }

        $default = trim((string) static::get('seo_description'));

        return $default !== '' ? $default : static::slogan();
    }

    /**
     * 页脚版权文案（支持 {year} / {site_name} / {slogan}）。
     */
    public static function copyright(): string
    {
        return static::placeholders((string) static::get('footer_copyright'));
    }

    /**
     * 页脚标语：优先使用单独配置，其次站点标语。
     */
    public static function footerSlogan(): string
    {
        $slogan = trim((string) static::get('footer_slogan'));

        return $slogan !== '' ? $slogan : static::slogan();
    }

    public static function placeholders(string $text): string
    {
        return str_replace(
            ['{year}', '{site_name}', '{slogan}'],
            [date('Y'), static::siteName(), static::slogan()],
            $text,
        );
    }

    public static function status(): string
    {
        $status = (string) static::get('site_status', 'open');

        return array_key_exists($status, self::STATUSES) ? $status : 'open';
    }

    public static function statusLabel(): string
    {
        return self::STATUSES[static::status()];
    }

    public static function isOpen(): bool
    {
        return static::status() === 'open';
    }
}
