<?php

namespace App\Services;

use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * 网站收录查询：抓取百度 / 必应 / 搜狗 / 360 的「site:域名」结果页，解析各家给出的收录量。
 *
 * 四点必须记住的事实（页面上「数据来源与说明」也是照这个写的）：
 *  1. 四家都没有公开的收录量接口，能拿到的只有结果页上的估算值；
 *  2. 各家口径不同（是否含子域名、是否去重、是否只统计已建索引的页面都不一样），
 *     数字只能横向参考，不能相加，也不能当作精确数据；
 *  3. 反爬很严，尤其百度对数据中心 IP 直接返回安全验证页。这里不绕过验证：
 *     解析不到就如实说明「需要人工确认」并给出自己去搜的链接，绝不编造数字；
 *  4. 同一域名在同一引擎下的结果缓存 cache_ttl 秒，前台可勾选「跳过缓存」强制重抓。
 *
 * 抓取走并发（Http::pool），四家同时发出，总耗时约等于最慢的一家；某一家失败不影响其它家。
 */
class SiteIndexService
{
    /**
     * 域名输入允许的最大长度。
     */
    public const MAX_INPUT_LENGTH = 200;

    /**
     * 支持的搜索引擎：标识 => 展示名。
     */
    public const ENGINES = [
        'baidu' => '百度',
        'bing' => '必应',
        'sogou' => '搜狗',
        'so360' => '360 搜索',
    ];

    /**
     * 抓取用的 UA：各家都会按 UA 做基础判定，用真实浏览器标识才可能拿到结果页。
     */
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
        .'(KHTML, like Gecko) Chrome/125.0.0.0 Safari/537.36';

    /**
     * 给访客人工核对的地址。
     */
    private const SEARCH_URLS = [
        'baidu' => 'https://www.baidu.com/s?wd=site%3A{domain}',
        'bing' => 'https://cn.bing.com/search?q=site%3A{domain}',
        'sogou' => 'https://www.sogou.com/web?query=site%3A{domain}',
        'so360' => 'https://www.so.com/s?q=site%3A{domain}',
    ];

    /**
     * 服务端实际抓取的地址，与展示地址的区别：
     *  - 百度 / 必应带上分页与语言参数，减少个性化差异；
     *  - 搜狗桌面版对服务端请求一律返回验证码页，改抓移动端结果页（同一份数据，结构更好解析）。
     */
    private const FETCH_URLS = [
        'baidu' => 'https://www.baidu.com/s?ie=utf-8&rn=10&wd=site%3A{domain}',
        'bing' => 'https://cn.bing.com/search?count=10&setlang=zh-CN&q=site%3A{domain}',
        'sogou' => 'https://wap.sogou.com/web/searchList.jsp?keyword=site%3A{domain}',
        'so360' => 'https://www.so.com/s?q=site%3A{domain}',
    ];

    /**
     * 各家的收录量文案：第一个捕获组是数字，第二个是可选单位（万 / 亿 / 英文单位）。
     */
    private const COUNT_PATTERNS = [
        'baidu' => [
            // 实际文案：「找到相关结果数约100,000,000个数字为估算值」——后面的说明也是百度自己加的
            '/找到相关结果数?[\s\x{00A0}]*约?[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*个/u',
            '/百度为您找到相关结果约[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*个/u',
            '/该网站共有[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*个网页被百度收录/u',
        ],
        'bing' => [
            // 实测同一入口会给出「约 669,000 个结果」与「190,000 条结果」两种文案，间隔还可能是 nbsp
            '/约?[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*(?:条|个)结果/u',
            '/About[\s\x{00A0}]+([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(thousand|million|billion)?[\s\x{00A0}]+results?/i',
        ],
        'sogou' => [
            '/找到约[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*条?结果/u',
            '/搜狗已为您找到约[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*条/u',
        ],
        'so360' => [
            '/该网站约[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*个网页被[\s\x{00A0}]*360[\s\x{00A0}]*(?:搜索)?收录/u',
            '/找到约[\s\x{00A0}]*([\d,]+(?:\.\d+)?)[\s\x{00A0}]*(万|亿)?[\s\x{00A0}]*个结果/u',
        ],
    ];

    /**
     * 结果页可信度：域名在页面里至少要出现这么多次，否则认为拿到了降级页面，数字不可信。
     *
     * 依据实测（真实 site: 结果页）：百度 8 次、360 23 次、必应 20 次以上；
     * 搜狗移动端只在站点信息行出现 1 次，所以给它 1 的阈值；
     * 而必应被降级、返回一堆不相干域名时只会出现 0～1 次。
     */
    private const DOMAIN_HITS_REQUIRED = [
        'baidu' => 3,
        'bing' => 3,
        'sogou' => 1,
        'so360' => 3,
    ];

    /**
     * 结果页出现这些字样说明被反爬拦住了（各家验证页的文案）。
     */
    private const BLOCKED_MARKERS = [
        'baidu' => ['百度安全验证', '请进行安全验证', '请输入验证码', '为了保护您'],
        'bing' => ['verify you are human', 'one last step', 'unusual traffic', 'captcha'],
        // 搜狗移动端被限流时会返回自己的验证码页：「此验证码用于确认这些请求…需要您协助验证」
        'sogou' => ['请输入验证码', 'antispider', '请先验证', '安全验证', '需要您协助验证', 'SourceVerifyCode'],
        'so360' => ['请输入验证码', '人机验证', '安全验证'],
    ];

    /**
     * 跳转后的地址里出现这些片段同样视为验证页。
     */
    private const BLOCKED_URL_MARKERS = ['wappass.baidu.com', 'antispider', '/captcha', 'verifycenter'];

    /**
     * 结果页出现这些字样说明这个域名一条都没被收录。
     */
    private const EMPTY_MARKERS = [
        '没有找到相关',
        '没有找到与',
        '未找到相关结果',
        '未找到相关搜索结果',
        '抱歉，没有找到',
        'no results found',
        'did not match any documents',
    ];

    /**
     * 工具是否可用。
     */
    public function enabled(): bool
    {
        return (bool) config('tool_site_index.enabled', true);
    }

    /**
     * 给前台展示的状态（不含任何请求结果）。
     *
     * @return array{enabled: bool, engines: list<array{key: string, name: string}>, cache_minutes: int, timeout: int, max_length: int, site_domain: string}
     */
    public function status(): array
    {
        $engines = [];

        foreach (self::ENGINES as $key => $name) {
            $engines[] = ['key' => $key, 'name' => $name];
        }

        return [
            'enabled' => $this->enabled(),
            'engines' => $engines,
            'cache_minutes' => $this->cacheMinutes(),
            'timeout' => max(3, (int) config('tool_site_index.timeout', 12)),
            'max_length' => self::MAX_INPUT_LENGTH,
            'site_domain' => $this->siteDomain(),
        ];
    }

    /**
     * 查询一个域名在四家搜索引擎的收录量。
     *
     * @return array<string, mixed>
     */
    public function check(string $input, bool $force = false): array
    {
        if (! $this->enabled()) {
            throw new RuntimeException('网站收录查询暂时关闭了，如需使用请联系站长开启。');
        }

        $domain = $this->normalizeDomain($input);
        $engines = $this->fetchAll($domain, $force);

        $found = array_filter($engines, fn (array $engine) => $engine['count'] !== null);
        $cached = array_filter($engines, fn (array $engine) => $engine['from_cache']);

        return [
            'domain' => $domain,
            'input' => trim($input),
            'engines' => array_values($engines),
            'found' => count($found),
            'total' => count($engines),
            'cached' => count($cached) > 0,
            'cache_minutes' => $this->cacheMinutes(),
            'checked_at' => now()->format('Y-m-d H:i:s'),
            'notes' => $this->notes($engines),
        ];
    }

    /**
     * 域名归一化：允许直接粘贴整条网址、带 www 的地址、site: 写法与中文域名。
     */
    public function normalizeDomain(string $input): string
    {
        $raw = trim($input);

        if ($raw === '') {
            throw new InvalidArgumentException('请输入要查询的域名，例如 example.com。');
        }

        if (mb_strlen($raw) > self::MAX_INPUT_LENGTH) {
            throw new InvalidArgumentException('输入内容过长，这里只需要域名，例如 example.com。');
        }

        // 不少人直接粘 site:example.com，这里顺手去掉
        $raw = trim((string) preg_replace('/^site\s*[:：]\s*/iu', '', $raw));
        $host = parse_url(str_contains($raw, '://') ? $raw : 'http://'.$raw, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            throw new InvalidArgumentException('没有识别出域名，请输入 example.com 这样的域名，也可以直接粘贴整条网址。');
        }

        $host = mb_strtolower(rtrim($host, '.'));

        // 至少两段，每段以字母 / 数字 / 汉字开头结尾（兼容中文域名与 xn-- 形式的 Punycode）
        if (preg_match('/^[\p{L}\p{N}]([\p{L}\p{N}-]{0,61}[\p{L}\p{N}])?(\.[\p{L}\p{N}]([\p{L}\p{N}-]{0,61}[\p{L}\p{N}])?)+$/u', $host) !== 1) {
            throw new InvalidArgumentException('「'.$host.'」看起来不是有效域名，请输入 example.com 这样的形式。');
        }

        return $host;
    }

    /*
    |--------------------------------------------------------------------------
    | 抓取与解析
    |--------------------------------------------------------------------------
    */

    /**
     * 四家一起查：命中缓存的直接复用，其余并发抓取后解析并写缓存。
     *
     * @return array<string, array<string, mixed>>
     */
    protected function fetchAll(string $domain, bool $force): array
    {
        $results = [];
        $pending = [];

        foreach (array_keys(self::ENGINES) as $key) {
            $cached = Cache::get($this->cacheKey($key, $domain));

            if (! $force && is_array($cached)) {
                // 保持固定顺序：前台卡片位置不会因为缓存命中与否而跳动
                $results[$key] = array_merge($cached, ['from_cache' => true]);

                continue;
            }

            $pending[$key] = str_replace('{domain}', rawurlencode($domain), self::FETCH_URLS[$key]);
        }

        if ($pending !== []) {
            $responses = $this->send($pending);

            foreach ($pending as $key => $fetchUrl) {
                $results[$key] = $this->interpret($key, $domain, $responses[$key] ?? null);
            }
        }

        $ordered = [];

        foreach (array_keys(self::ENGINES) as $key) {
            $ordered[$key] = $results[$key];
        }

        return $ordered;
    }

    /**
     * 并发发起请求。
     *
     * @param  array<string, string>  $urls
     * @return array<string, mixed>
     */
    protected function send(array $urls): array
    {
        return Http::pool(function (Pool $pool) use ($urls) {
            $requests = [];

            foreach ($urls as $key => $url) {
                $requests[] = $pool->as($key)
                    ->withHeaders([
                        'User-Agent' => self::USER_AGENT,
                        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                        'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
                    ])
                    ->connectTimeout(max(2, (int) config('tool_site_index.connect_timeout', 5)))
                    ->timeout(max(3, (int) config('tool_site_index.timeout', 12)))
                    ->get($url);
            }

            return $requests;
        });
    }

    /**
     * 把一次响应落成前台要的结构，并写入缓存。
     *
     * @return array<string, mixed>
     */
    protected function interpret(string $key, string $domain, mixed $response): array
    {
        $displayUrl = str_replace('{domain}', rawurlencode($domain), self::SEARCH_URLS[$key]);

        $payload = match (true) {
            ! $response instanceof Response => $this->engineResult(
                $key,
                $displayUrl,
                null,
                'error',
                '请求失败：'.($response instanceof Throwable ? $this->readableError($response->getMessage()) : '未知原因'),
            ),
            $response->failed() => $this->engineResult(
                $key,
                $displayUrl,
                null,
                'error',
                '返回 HTTP '.$response->status().'，可能被搜索引擎限流了，稍后再试。',
            ),
            default => $this->parse($key, $domain, $displayUrl, $response),
        };

        // 成功与「无结果」按配置时长复用；失败与拦截只缓存一分钟，避免反复触发限流
        Cache::put(
            $this->cacheKey($key, $domain),
            $payload,
            in_array($payload['status'], ['ok', 'empty'], true)
                ? max(60, (int) config('tool_site_index.cache_ttl', 300))
                : 60,
        );

        return $payload;
    }

    /**
     * 解析结果页：验证页 / 收录量 / 无结果 / 没有给出数字，四种情况分开处理。
     *
     * @return array<string, mixed>
     */
    protected function parse(string $key, string $domain, string $displayUrl, Response $response): array
    {
        $finalUrl = mb_strtolower($this->finalUrl($response, $displayUrl));
        $html = (string) $response->body();
        $text = $this->plainText($html);

        foreach (self::BLOCKED_URL_MARKERS as $marker) {
            if (str_contains($finalUrl, $marker)) {
                return $this->engineResult($key, $displayUrl, null, 'blocked', $this->blockedMessage($key));
            }
        }

        foreach (self::BLOCKED_MARKERS[$key] as $marker) {
            if (mb_stripos($text, $marker) !== false || mb_stripos($html, $marker) !== false) {
                return $this->engineResult($key, $displayUrl, null, 'blocked', $this->blockedMessage($key));
            }
        }

        $hit = $this->matchCount($text, self::COUNT_PATTERNS[$key]);

        if ($hit !== null) {
            // 可信度检查：结果页里几乎没出现这个域名，说明拿到的是降级 / 相关结果页，这个数字不能报给访客
            if (mb_substr_count(mb_strtolower($text), $domain) < self::DOMAIN_HITS_REQUIRED[$key]) {
                return $this->engineResult($key, $displayUrl, null, 'mismatch', $this->mismatchMessage($key));
            }

            return $this->engineResult($key, $displayUrl, $hit['count'], 'ok', null, $hit['raw']);
        }

        foreach (self::EMPTY_MARKERS as $marker) {
            if (mb_stripos($text, $marker) !== false) {
                return $this->engineResult($key, $displayUrl, 0, 'empty', '结果页没有匹配到任何页面，也就是这个域名目前没有被收录。');
            }
        }

        return $this->engineResult(
            $key,
            $displayUrl,
            null,
            'no_count',
            '结果页这次没有给出收录数量（部分引擎对 site: 查询只列结果不给数字），点右侧可以在自己的浏览器里确认。',
        );
    }

    /**
     * 在纯文本里按顺序尝试多个正则，取第一个命中的数字。
     *
     * @param  list<string>  $patterns
     * @return array{count: int, raw: string}|null
     */
    protected function matchCount(string $text, array $patterns): ?array
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $matches, PREG_OFFSET_CAPTURE) !== 1) {
                continue;
            }

            // PREG_OFFSET_CAPTURE 给的是字节偏移，这里先换算成字符偏移再截取，避免中文把片段切跑
            $chars = mb_strlen(substr($text, 0, (int) $matches[1][1]), 'UTF-8');
            $number = (float) str_replace(',', '', (string) $matches[1][0]);
            $unit = mb_strtolower((string) ($matches[2][0] ?? ''));

            $number *= match ($unit) {
                '万', 'thousand' => 10000,
                '亿' => 100000000,
                'million' => 1000000,
                'billion' => 1000000000,
                default => 1,
            };

            return [
                'count' => (int) round($number),
                'raw' => mb_substr($text, max(0, $chars - 26), 96),
            ];
        }

        return null;
    }

    /**
     * 组装单个搜索引擎的结果结构。
     *
     * @return array<string, mixed>
     */
    protected function engineResult(
        string $key,
        string $url,
        ?int $count,
        string $status,
        ?string $message = null,
        ?string $raw = null,
    ): array {
        return [
            'key' => $key,
            'name' => self::ENGINES[$key],
            'url' => $url,
            'count' => $count,
            'raw' => $raw,
            'status' => $status,
            'message' => $message,
            'fetched_at' => now()->format('H:i:s'),
            'from_cache' => false,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | 辅助
    |--------------------------------------------------------------------------
    */

    protected function cacheKey(string $key, string $domain): string
    {
        return 'site-index:'.$key.':'.$domain;
    }

    protected function cacheMinutes(): int
    {
        return max(1, (int) round(max(60, (int) config('tool_site_index.cache_ttl', 300)) / 60));
    }

    /**
     * 抓取结束后浏览器地址栏里的地址（用于识别跳转到验证页的情况）。
     */
    protected function finalUrl(Response $response, string $fallback): string
    {
        try {
            return (string) ($response->effectiveUri() ?? $fallback);
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * 去掉标签、脚本与多余空白，只留可见文本，便于按文案解析。
     */
    protected function plainText(string $html): string
    {
        $text = (string) preg_replace(
            ['#<script\b[^>]*>.*?</script>#is', '#<style\b[^>]*>.*?</style>#is', '#<!--.*?-->#s'],
            ' ',
            $html,
        );

        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    protected function blockedMessage(string $key): string
    {
        return self::ENGINES[$key].'返回的是安全验证页（服务端 IP 很容易被拦），没能取到收录数；'
            .'点右侧可以在自己的浏览器里打开同一句 site: 查询人工确认。';
    }

    /**
     * 拿到降级页时的说明。必应的降级最典型：它会把 site: 查询回退成其它关键词的结果
     * （页面里几乎不出现目标域名），这时给出的数量与域名无关，绝不能当收录量报出去。
     */
    protected function mismatchMessage(string $key): string
    {
        if ($key === 'bing') {
            return '必应这次返回的是降级结果——列出的全是别的域名的页面，不是 site: 查询的结果，'
                .'它给出的数量与这个域名无关，所以不报。可以点右侧在自己的浏览器里查（必要时切到「国际版」），'
                .'或者过一分钟再点一次查询（失败结果只缓存 60 秒，必应恢复后就能取到数字）。';
        }

        return self::ENGINES[$key].'这次返回的结果页里几乎没有出现这个域名，多半也是降级 / 相关结果页，'
            .'没能取到可信的收录数；点右侧可以自己确认一下。';
    }

    protected function readableError(string $message): string
    {
        return str_contains(mb_strtolower($message), 'timeout') || str_contains($message, 'timed out')
            ? '连接超时'
            : mb_substr($message, 0, 120);
    }

    /**
     * 总结性的提示文案（页面上「提示」卡片用）。
     *
     * @param  array<string, array<string, mixed>>  $engines
     * @return list<string>
     */
    protected function notes(array $engines): array
    {
        $notes = [];

        foreach ($engines as $engine) {
            if ($engine['status'] === 'blocked') {
                $notes[] = $engine['name'].' 返回的是安全验证页，这次没取到数字——这是服务端 IP 的常见情况，用自己的浏览器打开右侧链接通常能正常看到。';
            }

            if ($engine['status'] === 'no_count') {
                $notes[] = $engine['name'].' 的结果页这次没有给出收录数量，可能是该引擎对 site: 查询只列结果不给数字。';
            }

            if ($engine['status'] === 'mismatch') {
                $notes[] = $engine['name'].' 返回的是降级结果（页面里几乎没有这个域名），它给出的数量与这个域名无关，已按「未取到」处理。'
                    .($engine['key'] === 'bing'
                        ? '必应这种降级是反爬触发的，等一会儿再点一次查询，或者在浏览器里切到「国际版」，通常就能看到数字。'
                        : '');
            }

            if ($engine['status'] === 'error') {
                $notes[] = $engine['name'].' 请求失败（'.$engine['message'].'），稍后可以再试一次。';
            }
        }

        // 实测：qq.com、github.com 在百度与 360 上都返回 100,000,000，搜狗对若干大站都停在约 5 亿，
        // 这是各家自己的展示上限，不是精确收录量；命中时补一句说明，避免访客误读
        $capped = array_filter($engines, fn (array $engine) => ($engine['count'] ?? null) >= 100000000);

        if ($capped !== []) {
            $names = implode('、', array_map(fn (array $engine) => $engine['name'], $capped));
            $notes[] = $names.' 给出的数字顶到了各家的展示上限（百度 / 360 常见 1 亿、搜狗约 5 亿），'
                .'这种整数只代表「收录了很多页面」，不是精确收录量。';
        }

        $cached = array_filter($engines, fn (array $engine) => $engine['from_cache']);

        if ($cached !== []) {
            $names = implode('、', array_map(fn (array $engine) => $engine['name'], $cached));
            $notes[] = $names.' 的结果来自 '.(string) max(60, (int) config('tool_site_index.cache_ttl', 300)).' 秒内的缓存，勾选「跳过缓存」可以强制重新抓取。';
        }

        $notes[] = '各家的收录口径不同（是否含子域名、是否去重、是否只算已建索引的页面都不一样），数字只作参考，不能相加。';

        return $notes;
    }

    /**
     * 站点自己的域名，给访客一个现成的示例。
     */
    protected function siteDomain(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return '';
        }

        $host = mb_strtolower($host);

        // 本机调试时 app.url 是 localhost 或 IP，给不出有意义的示例
        if (! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return '';
        }

        return $host;
    }
}
