<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * 和风天气（QWeather）：城市搜索、实时天气、逐天 / 逐小时预报、生活指数、空气质量与预警。
 *
 * 认证只用 API Key，通过请求头 X-QW-Api-Key 传递：和风明确要求不要同时使用多种
 * 认证方式，所以这里不会再把 key 放进 query，也不会附加 JWT 头。
 *
 * 上游数据约 10 分钟更新一次，同一城市 / 接口的响应会在本地缓存
 * config('qweather.cache_ttl') 秒：既省配额，也符合官方「缓存自己的数据」的建议。
 * 只有成功（code=200）的响应才写缓存，避免把一次偶发失败缓存十分钟。
 */
class QWeatherService
{
    /**
     * 城市关键词允许的最大长度。
     */
    public const MAX_KEYWORD_LENGTH = 60;

    /**
     * 上游接口地址（相对 API Host）。
     */
    private const PATH_GEO = '/geo/v2/city/lookup';

    private const PATH_NOW = '/v7/weather/now';

    private const PATH_DAILY = '/v7/weather/3d';

    private const PATH_HOURLY = '/v7/weather/24h';

    private const PATH_INDICES = '/v7/indices/1d';

    private const PATH_AIR = '/v7/air/now';

    private const PATH_WARNING = '/v7/warning/now';

    /**
     * 状态码 → 提示文案；区分「用户改一下输入就行」与「服务侧问题」。
     */
    private const USER_ERRORS = [
        '400' => '请求参数有误，换个城市名称或用 LocationID 再试试。',
        '404' => '没有找到这个城市，可以换成「北京」「杭州」这样的城市名。',
        '204' => '该地区暂时没有天气数据，换一个城市试试。',
    ];

    private const SERVICE_ERRORS = [
        '401' => '和风天气认证失败：API Key 无效或已删除，请在后台「网站配置 → 天气服务」中更新。',
        '402' => '和风天气的访问量已用尽或余额不足，请检查账号的订阅额度。',
        '403' => '和风天气拒绝了这次请求：当前订阅不包含该数据，或 API Host 与账号不匹配。',
        '429' => '请求过于频繁，已触发和风天气的频率限制，请稍后再试。',
        '500' => '和风天气服务端异常，请稍后再试。',
    ];

    /**
     * 本次查询的实时天气是否直接来自缓存。
     * 调用方（WeatherGuard）据此判断要不要扣每日上游配额：
     * 命中缓存的重复查询不扣，来回看同一个城市就不会被限流。
     */
    protected bool $nowServedFromCache = false;

    /**
     * 工具是否可用（后台开关 + 配置项都为真）。
     */
    public function enabled(): bool
    {
        return (bool) config('qweather.enabled', true) && SiteSettings::bool('weather_enabled');
    }

    /**
     * 是否已配置好 Key 与 Host。
     */
    public function configured(): bool
    {
        return $this->key() !== null && $this->hostValue() !== '';
    }

    /**
     * 给前台展示的配置状态（不含 Key 明文，也不因为 Host 写错就抛异常）。
     *
     * @return array{enabled: bool, configured: bool, has_key: bool, has_host: bool, host: string, host_valid: bool, key_hint: string|null, default_location: string, cache_minutes: int}
     */
    public function status(): array
    {
        $key = $this->key();
        $host = $this->hostValue();

        return [
            'enabled' => $this->enabled(),
            'configured' => $this->configured(),
            'has_key' => $key !== null,
            'has_host' => $host !== '',
            'host' => $host,
            'host_valid' => $host !== '' && $this->hostProblem($host) === null,
            'key_hint' => $key === null ? null : substr($key, 0, 4).'****'.substr($key, -2),
            'default_location' => $this->defaultLocation(),
            'cache_minutes' => max(1, (int) round(((int) config('qweather.cache_ttl', 600)) / 60)),
        ];
    }

    /**
     * 打开工具页时的默认城市。
     */
    public function defaultLocation(): string
    {
        $location = trim((string) SiteSettings::get('weather_default_location'));

        if ($location === '') {
            $location = trim((string) config('qweather.default_location', '临沂'));
        }

        return $location === '' ? '临沂' : $location;
    }

    /**
     * 城市搜索（GeoAPI）：把关键词换成 LocationID 与经纬度。
     *
     * @return list<array<string, string>>
     */
    public function searchCities(string $keyword, int $limit = 10): array
    {
        $keyword = trim($keyword);
        $limit = max(1, min(20, $limit));

        if ($keyword === '') {
            throw new InvalidArgumentException('请输入要查询的城市名称。');
        }

        if (mb_strlen($keyword) > self::MAX_KEYWORD_LENGTH) {
            throw new InvalidArgumentException('城市名称过长，请输入更短的关键词。');
        }

        $data = $this->request(self::PATH_GEO, [
            'location' => $keyword,
            'number' => $limit,
            'lang' => 'zh',
        ]);

        $cities = [];

        foreach ((array) ($data['location'] ?? []) as $item) {
            if (! is_array($item) || ! isset($item['id'])) {
                continue;
            }

            $city = [
                'id' => (string) $item['id'],
                'name' => (string) ($item['name'] ?? ''),
                'adm1' => (string) ($item['adm1'] ?? ''),
                'adm2' => (string) ($item['adm2'] ?? ''),
                'country' => (string) ($item['country'] ?? ''),
                'lat' => (string) ($item['lat'] ?? ''),
                'lon' => (string) ($item['lon'] ?? ''),
                'tz' => (string) ($item['tz'] ?? ''),
                'type' => (string) ($item['type'] ?? ''),
            ];

            $city['label'] = $this->cityLabel($city);

            $cities[] = $city;
        }

        if ($cities === []) {
            throw new InvalidArgumentException('没有找到这个城市，可以换成「北京」「杭州」这样的城市名，或者直接填 LocationID。');
        }

        return $cities;
    }

    /**
     * 查询一个城市的完整天气信息（实时 + 预报 + 指数 + 空气 + 预警）。
     *
     * 实时天气是核心数据，取不到就直接报错；其余几项取不到只置空并附一条提示，
     * 避免因为某个接口没权限就让整页打不开。
     *
     * @return array<string, mixed>
     */
    public function weather(string $keyword): array
    {
        $cities = $this->searchCities($keyword);
        $city = $cities[0];
        $id = $city['id'];

        // 判断这次是不是「同一个城市的重复查询」：实时天气命中缓存就算，
        // 调用方据此决定要不要扣除每日上游配额（见 WeatherGuard）
        $this->nowServedFromCache = false;
        $now = $this->request(self::PATH_NOW, ['location' => $id, 'lang' => 'zh', 'unit' => 'm']);

        $notes = [];

        return [
            'location' => $city,
            'candidates' => array_slice($cities, 1, 5),
            'cached' => $this->nowServedFromCache,
            'now' => $this->mapNow((array) ($now['now'] ?? [])),
            'update_time' => (string) ($now['updateTime'] ?? ''),
            'fx_link' => (string) ($now['fxLink'] ?? ''),
            'daily' => $this->attempt($notes, '逐天预报', fn () => array_map(
                fn (array $day) => $this->mapDay($day),
                (array) ($this->request(self::PATH_DAILY, ['location' => $id, 'lang' => 'zh', 'unit' => 'm'])['daily'] ?? []),
            ), []),
            'hourly' => $this->attempt($notes, '逐小时预报', fn () => array_map(
                fn (array $hour) => $this->mapHour($hour),
                (array) ($this->request(self::PATH_HOURLY, ['location' => $id, 'lang' => 'zh', 'unit' => 'm'])['hourly'] ?? []),
            ), []),
            'indices' => $this->attempt($notes, '生活指数', fn () => array_map(
                fn (array $index) => [
                    'type' => (string) ($index['type'] ?? ''),
                    'name' => (string) ($index['name'] ?? ''),
                    'category' => (string) ($index['category'] ?? ''),
                    'level' => (string) ($index['level'] ?? ''),
                    'text' => (string) ($index['text'] ?? ''),
                ],
                (array) ($this->request(self::PATH_INDICES, ['location' => $id, 'lang' => 'zh', 'type' => 0])['daily'] ?? []),
            ), []),
            'air' => $this->attempt($notes, '空气质量', fn () => $this->mapAir(
                (array) ($this->request(self::PATH_AIR, ['location' => $id, 'lang' => 'zh'])['now'] ?? []),
            )),
            'warnings' => $this->attempt($notes, '天气预警', fn () => array_map(
                fn (array $warning) => [
                    'id' => (string) ($warning['id'] ?? ''),
                    'title' => (string) ($warning['title'] ?? ''),
                    'type' => (string) ($warning['typeName'] ?? $warning['type'] ?? ''),
                    'severity' => (string) ($warning['severity'] ?? ''),
                    'severity_color' => (string) ($warning['severityColor'] ?? ''),
                    'text' => (string) ($warning['text'] ?? ''),
                ],
                (array) ($this->request(self::PATH_WARNING, ['location' => $id, 'lang' => 'zh'])['warning'] ?? []),
            ), []),
            'source' => array_values(array_filter((array) ($now['refer']['sources'] ?? []))),
            'license' => array_values(array_filter((array) ($now['refer']['license'] ?? []))),
            'notes' => $notes,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 上游请求
    |--------------------------------------------------------------------------
    */

    /**
     * 调用一个上游接口，成功时返回解析后的数组（并写缓存）。
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function request(string $path, array $query): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('天气查询暂不可用，如需使用请联系站长开启。');
        }

        $key = $this->key();

        if ($key === null) {
            throw new RuntimeException('天气查询还没有配置和风天气的 API Key，请联系站长在后台填写。');
        }

        $host = $this->hostOrConfig();
        $url = 'https://'.$host.$path;
        $cacheKey = 'qweather:'.md5($url.'?'.http_build_query($query));

        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            if ($path === self::PATH_NOW) {
                $this->nowServedFromCache = true;
            }

            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'X-QW-Api-Key' => $key,
                'Accept-Encoding' => 'gzip',
                'User-Agent' => 'xml_blog/1.0 (+'.(string) config('app.url').')',
            ])
                ->connectTimeout(max(2, (int) config('qweather.connect_timeout', 5)))
                ->timeout(max(3, (int) config('qweather.timeout', 10)))
                ->acceptJson()
                ->get($url, $query);
        } catch (ConnectionException $exception) {
            // 只记录目标主机与错误，不落完整 URL / 响应内容，避免日志泄露查询参数
            Log::warning('和风天气请求失败', ['host' => $host, 'error' => $exception->getMessage()]);

            throw new RuntimeException($this->connectionMessage($host, $exception), 0, $exception);
        }

        if (! $response->successful()) {
            throw $this->httpException($response, $host);
        }

        $data = $response->json();

        if (! is_array($data)) {
            Log::warning('和风天气返回了无法解析的响应', [
                'host' => $host,
                'status' => $response->status(),
                'length' => strlen((string) $response->body()),
            ]);

            throw new RuntimeException('和风天气返回的数据无法解析。');
        }

        // 失败要么带旧格式的 code，要么带新格式（RFC 7807）的 error；两者都没有就按成功处理，
        // 这样新旧两种响应结构都能用
        $code = (string) ($data['code'] ?? '');

        if ($code === '' && ! isset($data['error'])) {
            $code = '200';
        }

        if ($code !== '200') {
            throw $this->exceptionFor($code);
        }

        Cache::put($cacheKey, $data, max(60, (int) config('qweather.cache_ttl', 600)));

        return $data;
    }

    /**
     * HTTP 层非 2xx：新版接口用 RFC 7807（{"error":{...}}），旧版还是 {"code":"xxx"}，
     * 两种都能给出可读提示，其中 Invalid Host 单独说明怎么修。
     */
    protected function httpException(Response $response, string $host): Throwable
    {
        $status = $response->status();
        $data = $response->json();
        $error = is_array($data) && is_array($data['error'] ?? null) ? $data['error'] : null;

        if ($error !== null) {
            $type = (string) ($error['type'] ?? '');
            $detail = (string) ($error['detail'] ?? '');
            $title = (string) ($error['title'] ?? '');

            if (str_contains($type, 'invalid-host') || stripos($detail.$title, 'API Host') !== false) {
                return new RuntimeException(
                    "和风天气拒绝了 API Host「{$host}」：这个域名无效或未授权给当前 Key。"
                    .'请到和风控制台「设置 → API Host」复制你自己的专属域名（形如 abcdefg.xy.qweatherapi.com）填到后台；'
                    .'公共地址 devapi.qweather.com / api.qweather.com 对新账号已不可用。'
                );
            }

            $text = $detail !== '' ? $detail : $title;

            if ($text !== '') {
                return new RuntimeException("和风天气返回错误（HTTP {$status}）：{$text}");
            }
        }

        return new RuntimeException("和风天气返回异常（HTTP {$status}），请稍后再试。");
    }

    /**
     * 连接失败的提示：区分解析失败 / 超时 / 证书 / 连不上，并带上实际请求的 Host。
     */
    protected function connectionMessage(string $host, ConnectionException $exception): string
    {
        $reason = strtolower($exception->getMessage());

        $hint = match (true) {
            str_contains($reason, 'resolve') || str_contains($reason, 'getaddrinfo') || str_contains($reason, 'name or service') => '域名解析失败，检查 API Host 是否拼写正确',
            str_contains($reason, 'timed out') || str_contains($reason, 'timeout') => '连接超时，检查服务器能否出网、有没有被防火墙拦住',
            str_contains($reason, 'certificate') || str_contains($reason, 'ssl') => 'HTTPS 证书校验失败，检查服务器的 CA 证书是否齐全',
            str_contains($reason, 'could not connect') || str_contains($reason, 'refused') => '连不上，检查 API Host 与端口是否正确',
            default => '网络请求失败',
        };

        return "连接和风天气「{$host}」失败：{$hint}。详细错误已写入日志，可让站长查看 storage/logs。";
    }

    /**
     * 把上游状态码翻译成可读异常：用户能自己改的算输入问题，其余算服务问题。
     */
    protected function exceptionFor(string $code): Throwable
    {
        if (isset(self::USER_ERRORS[$code])) {
            return new InvalidArgumentException(self::USER_ERRORS[$code]);
        }

        if (isset(self::SERVICE_ERRORS[$code])) {
            return new RuntimeException(self::SERVICE_ERRORS[$code]);
        }

        return new RuntimeException("和风天气返回了未知状态（code {$code}），请稍后再试。");
    }

    /**
     * 可选数据：取不到不影响整体，记一条提示即可。
     *
     * @param  list<string>  $notes
     */
    protected function attempt(array &$notes, string $label, callable $callback, mixed $fallback = null): mixed
    {
        try {
            return $callback();
        } catch (Throwable) {
            $notes[] = "{$label}暂时取不到（可能是订阅不含该数据或上游波动），其余数据不受影响。";

            return $fallback;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 配置读取
    |--------------------------------------------------------------------------
    */

    /**
     * API Key：后台配置优先，其次 .env。
     */
    protected function key(): ?string
    {
        $key = trim((string) SiteSettings::get('weather_key'));

        if ($key === '') {
            $key = trim((string) config('qweather.key'));
        }

        return $key === '' ? null : $key;
    }

    /**
     * API Host：后台配置优先，其次 .env；去掉可能一起粘贴进来的协议与结尾斜杠。
     * 这里只做取值，不判断合法性（页面要能在写错时把当前值原样显示出来）。
     */
    protected function hostValue(): string
    {
        $host = trim((string) SiteSettings::get('weather_host'));

        if ($host === '') {
            $host = trim((string) config('qweather.host'));
        }

        $host = (string) preg_replace('#^https?://#i', '', $host);
        $host = (string) strtok($host, '/');

        return rtrim($host, '/');
    }

    /**
     * 校验后的 API Host，可直接拼进请求地址。
     */
    protected function hostOrConfig(): string
    {
        $host = $this->hostValue();

        if ($host === '') {
            throw new RuntimeException('天气查询还没有配置和风天气的 API Host，请在后台「网站配置 → 天气服务」中填写。');
        }

        $problem = $this->hostProblem($host);

        if ($problem !== null) {
            throw new RuntimeException($problem);
        }

        return $host;
    }

    /**
     * Host 的问题描述，没问题时返回 null。
     */
    protected function hostProblem(string $host): ?string
    {
        $hostname = $host;

        if (preg_match('#^(.+):(\d{2,5})$#', $host, $matched) === 1) {
            $hostname = $matched[1];
        }

        if (in_array(strtolower($hostname), ['localhost', 'localhost.localdomain'], true)
            || filter_var($hostname, FILTER_VALIDATE_IP) !== false) {
            return "和风天气的 API Host 不能是 IP 或 localhost（当前是「{$host}」）：这里要填和风控制台「设置 → API Host」里"
                .'分配的专属域名，形如 abcdefg.xy.qweatherapi.com。';
        }

        // 必须是「域名 + 可选端口」，带路径、缺后缀等写法都会拼出错误的请求地址
        if (preg_match('#^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]*[a-z0-9])?)+$#i', $hostname) !== 1) {
            return "和风天气的 API Host 配置不正确（当前是「{$host}」）：这里要填和风控制台「设置 → API Host」里分配的专属域名，"
                .'形如 abcdefg.xy.qweatherapi.com，不用带 https:// 或路径。';
        }

        // 把本站地址填进来是很常见的误会，单独提示一下
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (is_string($appHost) && $appHost !== '' && strcasecmp($appHost, $hostname) === 0) {
            return "和风天气的 API Host 填成了本站域名（{$hostname}）：这里要填和风控制台「设置 → API Host」里分配的专属域名，"
                .'形如 abcdefg.xy.qweatherapi.com。';
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | 字段整理
    |--------------------------------------------------------------------------
    */

    /**
     * 城市展示名：北京 / 北京市 东城，去掉重复的省市前缀。
     *
     * @param  array<string, string>  $city
     */
    protected function cityLabel(array $city): string
    {
        $keep = [];
        $seen = [];

        foreach ([$city['adm1'], $city['adm2'], $city['name']] as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            $fingerprint = (string) preg_replace('/(省|市|县|区|自治区|特别行政区|自治州|地区|盟)$/u', '', $part);

            if (isset($seen[$fingerprint])) {
                continue;
            }

            $seen[$fingerprint] = true;
            $keep[] = $part;
        }

        $label = implode(' ', $keep);

        if ($label !== '' && $city['country'] !== '' && $city['country'] !== '中国') {
            $label = $city['country'].' '.$label;
        }

        return $label === '' ? $city['name'] : $label;
    }

    /**
     * @param  array<string, mixed>  $now
     * @return array<string, mixed>
     */
    protected function mapNow(array $now): array
    {
        return [
            'obs_time' => (string) ($now['obsTime'] ?? ''),
            'temp' => $this->number($now['temp'] ?? null),
            'feels_like' => $this->number($now['feelsLike'] ?? null),
            'text' => (string) ($now['text'] ?? ''),
            'icon' => (string) ($now['icon'] ?? ''),
            'wind_dir' => (string) ($now['windDir'] ?? ''),
            'wind_scale' => (string) ($now['windScale'] ?? ''),
            'wind_speed' => $this->number($now['windSpeed'] ?? null),
            'humidity' => $this->number($now['humidity'] ?? null),
            'precip' => $this->number($now['precip'] ?? null),
            'pressure' => $this->number($now['pressure'] ?? null),
            'vis' => $this->number($now['vis'] ?? null),
            'cloud' => $this->number($now['cloud'] ?? null),
            'dew' => $this->number($now['dew'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $day
     * @return array<string, mixed>
     */
    protected function mapDay(array $day): array
    {
        return [
            'date' => (string) ($day['fxDate'] ?? ''),
            'week' => $this->weekday((string) ($day['fxDate'] ?? '')),
            'text_day' => (string) ($day['textDay'] ?? ''),
            'text_night' => (string) ($day['textNight'] ?? ''),
            'icon_day' => (string) ($day['iconDay'] ?? ''),
            'icon_night' => (string) ($day['iconNight'] ?? ''),
            'temp_max' => $this->number($day['tempMax'] ?? null),
            'temp_min' => $this->number($day['tempMin'] ?? null),
            'precip' => $this->number($day['precip'] ?? null),
            'humidity' => $this->number($day['humidity'] ?? null),
            'wind_dir' => (string) ($day['windDirDay'] ?? ''),
            'wind_scale' => (string) ($day['windScaleDay'] ?? ''),
            'sunrise' => (string) ($day['sunrise'] ?? ''),
            'sunset' => (string) ($day['sunset'] ?? ''),
            'uv_index' => $this->number($day['uvIndex'] ?? null),
            'moon_phase' => (string) ($day['moonPhase'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $hour
     * @return array<string, mixed>
     */
    protected function mapHour(array $hour): array
    {
        return [
            'time' => (string) ($hour['fxTime'] ?? ''),
            'temp' => $this->number($hour['temp'] ?? null),
            'text' => (string) ($hour['text'] ?? ''),
            'icon' => (string) ($hour['icon'] ?? ''),
            'wind_dir' => (string) ($hour['windDir'] ?? ''),
            'wind_scale' => (string) ($hour['windScale'] ?? ''),
            'humidity' => $this->number($hour['humidity'] ?? null),
            'pop' => $this->number($hour['pop'] ?? null),
        ];
    }

    /**
     * @param  array<string, mixed>  $now
     * @return array<string, mixed>|null
     */
    protected function mapAir(array $now): ?array
    {
        if (($now['aqi'] ?? '') === '') {
            return null;
        }

        return [
            'pub_time' => (string) ($now['pubTime'] ?? ''),
            'aqi' => $this->number($now['aqi'] ?? null),
            'level' => (string) ($now['level'] ?? ''),
            'category' => (string) ($now['category'] ?? ''),
            'primary' => (string) ($now['primary'] ?? ''),
            'pm2p5' => $this->number($now['pm2p5'] ?? null),
            'pm10' => $this->number($now['pm10'] ?? null),
            'no2' => $this->number($now['no2'] ?? null),
            'so2' => $this->number($now['so2'] ?? null),
            'co' => $this->number($now['co'] ?? null),
            'o3' => $this->number($now['o3'] ?? null),
        ];
    }

    /**
     * 上游把数值也当字符串返回，这里统一转成数字（取不到时为 null）。
     */
    protected function number(mixed $value): int|float|null
    {
        if ($value === null || $value === '' || ! is_numeric($value)) {
            return null;
        }

        $number = $value + 0;

        return is_float($number) && floor($number) === $number ? (int) $number : $number;
    }

    /**
     * 日期转星期，用于逐天预报的显示。
     */
    protected function weekday(string $date): string
    {
        $timestamp = strtotime($date);

        if ($timestamp === false) {
            return '';
        }

        return ['周日', '周一', '周二', '周三', '周四', '周五', '周六'][(int) date('w', $timestamp)];
    }
}
