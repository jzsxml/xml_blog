<?php

namespace App\Services;

use App\Exceptions\WechatChannelsLinkException;
use App\Support\ShortVideo\Upstream\Douyin\DouyinParser;
use App\Support\ShortVideo\Upstream\Kuaishou\KuaishouSpider;
use App\Support\ShortVideo\Upstream\Xiaohongshu\XiaohongshuParser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * 短视频去水印解析：识别平台 → 调用对应解析器 → 统一结果结构。
 *
 * 解析代码内置在 app/Support/ShortVideo/Upstream 下，来自开源项目
 * jiuhunwl/short_videos（MIT，作者 JH-Ahua），仅调整命名空间与输出方式。
 */
class ShortVideoService
{
    public const STREAM_CACHE_PREFIX = 'short-video-stream:';

    /**
     * 平台注册表。
     *
     * driver:
     *  - class：类解析器（parse() 返回 JSON 字符串，或 analyze() 返回数组）
     *  - script：上游的脚本式文件，通过输出缓冲捕获其 JSON 输出
     */
    public const PLATFORMS = [
        'douyin' => [
            'label' => '抖音',
            'hosts' => ['douyin.com', 'iesdouyin.com'],
            'driver' => 'class',
            'class' => DouyinParser::class,
            'cookie' => true,
            'fallback' => 'douyin_web',
        ],
        'douyin_web' => [
            'label' => '抖音（免 Cookie 版）',
            'hosts' => [],
            'driver' => 'script',
            'file' => 'DouyinWeb/douyin.php',
            'function' => 'App\Support\ShortVideo\Upstream\DouyinWeb\parse',
            'cookie' => false,
        ],
        'kuaishou' => [
            'label' => '快手',
            'hosts' => ['kuaishou.com', 'gifshow.com', 'chenzhongtech.com'],
            'driver' => 'class',
            'class' => KuaishouSpider::class,
            'cookie' => true,
        ],
        'xiaohongshu' => [
            'label' => '小红书',
            // xhslink.com / xhslink.cn 都是 App「复制链接」给出的短链域名，两者都要放行
            'hosts' => ['xiaohongshu.com', 'xhslink.com', 'xhslink.cn', 'xhs.cn'],
            'driver' => 'class',
            'class' => XiaohongshuParser::class,
            'cookie' => true,
        ],
        'weibo' => [
            'label' => '微博',
            'hosts' => ['weibo.com', 'weibo.cn', 't.cn'],
            'driver' => 'script',
            'file' => 'Weibo/weibo_v.php',
            'function' => 'App\Support\ShortVideo\Upstream\Weibo\parse',
            'cookie' => false,
        ],
        'toutiao' => [
            'label' => '今日头条',
            'hosts' => ['toutiao.com'],
            'driver' => 'script',
            'file' => 'Toutiao/toutiao.php',
            'function' => 'App\Support\ShortVideo\Upstream\Toutiao\parse',
            'cookie' => false,
        ],
        'pipixia' => [
            'label' => '皮皮虾',
            'hosts' => ['pipix.com', 'pipixia.com'],
            'driver' => 'script',
            'file' => 'Pipixia/ppxia.php',
            'function' => 'App\Support\ShortVideo\Upstream\Pipixia\parse',
            'cookie' => false,
        ],
    ];

    public const MAX_URL_LENGTH = 500;

    /**
     * 上游快手解析器要求的移动端 UA。
     */
    private const USER_AGENT = 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.6 Mobile/15E148 Safari/604.1 Edg/122.0.0.0';

    public const TYPES = [
        'video' => '视频',
        'image' => '图集',
        'live' => '实况图',
        'unknown' => '未知类型',
    ];

    /**
     * 判断 Cookie 是否带登录态的关键字段（命中任意一个即视为已登录）。
     *
     * 实测：抖音只填 fg_uid（设备标识）时接口仍按游客处理，解析必然失败；
     * 快手需要 userId / kuaishou.web.cp.api_st，小红书需要 web_session / a1。
     */
    public const COOKIE_FIELDS = [
        'douyin' => ['sessionid', 'sessionid_ss', 'odin_tt', 'passport_csrf_token', 'ttwid', 'msToken', 'UIFID'],
        'kuaishou' => ['userId', 'kuaishou.web.cp.api_st', 'kuaishou.web.cp.api_ph', 'did'],
        'xiaohongshu' => ['web_session', 'a1', 'gid', 'id_token'],
    ];

    /**
     * 兜底实现 → 主平台，用于复用主平台的 Cookie 与链接建议。
     */
    protected const FALLBACK_OF = [
        'douyin_web' => 'douyin',
    ];

    /**
     * 解析分享链接。
     *
     * @return array<string, mixed>
     */
    public function parse(string $url, ?string $platform = null): array
    {
        $url = $this->normalizeUrl($url);
        $this->assertNotWechatChannels($url);

        $key = $platform !== null && isset(self::PLATFORMS[$platform])
            ? $platform
            : $this->detect($url);

        if ($key === null) {
            throw new InvalidArgumentException(
                '无法识别该链接所属平台，目前支持：'.implode('、', $this->supportedLabels()).'。',
            );
        }

        // 关键防 SSRF：即使请求里显式指定了 platform，也必须校验 URL 的 host
        // 属于该平台的域名白名单，避免把「platform=douyin + url=内网地址」直接交给 curl。
        $this->assertPlatformHost($url, $key);

        $cacheKey = 'short-video:'.$key.':'.md5($url);

        return Cache::remember($cacheKey, max(60, (int) config('short_video.cache_ttl', 600)), function () use ($key, $url): array {
            try {
                $raw = $this->run($key, $url);
                $result = $this->normalize($raw, $key, $url);
            } catch (RuntimeException $exception) {
                $fallback = self::PLATFORMS[$key]['fallback'] ?? null;

                if ($fallback === null) {
                    throw $exception;
                }

                // 主解析失败时尝试兜底实现（例如抖音的免 Cookie 网页版）
                $raw = $this->run($fallback, $url);
                $result = $this->normalize($raw, $fallback, $url);

                $status = $this->cookieStatus()[$key] ?? null;
                $cookieHint = $status !== null && $status['login']
                    ? 'Cookie 已是登录态，可能是链接失效或平台接口调整。'
                    : '建议在 .env 中配置登录后的完整 Cookie 提高成功率。';

                $result['note'] = trim(($result['note'] ?? '')
                    .' 主解析失败，已改用'.self::PLATFORMS[$fallback]['label'].'；'.$cookieHint);
            }

            return $result;
        });
    }

    /**
     * 校验链接的 host 是否属于指定平台的域名白名单。
     *
     * 这是防 SSRF 的核心：解析器会把链接原样交给 curl（且跟随跳转），
     * 因此必须在进入解析器之前就把目标限制在平台域名内。
     */
    protected function assertPlatformHost(string $url, string $key): void
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $hosts = (array) (self::PLATFORMS[$key]['hosts'] ?? []);

        if ($host === '' || $hosts === []) {
            throw new InvalidArgumentException('链接格式不正确，请粘贴平台分享出来的原始链接。');
        }

        foreach ($hosts as $suffix) {
            $suffix = strtolower((string) $suffix);

            if ($suffix !== '' && ($host === $suffix || str_ends_with($host, '.'.$suffix))) {
                return;
            }
        }

        throw new InvalidArgumentException('链接地址与所选平台不匹配，请粘贴该平台的分享链接。');
    }

    /**
     * 是否为微信视频号分享（weixin.qq.com/sph/…）。
     */
    public function isWechatChannelsShare(string $input): bool
    {
        try {
            $url = $this->normalizeUrl($input);
        } catch (InvalidArgumentException) {
            return preg_match('#(?:https?://)?weixin\.qq\.com/sph/[\w-]+#iu', $input) === 1;
        }

        return $this->isWechatChannelsUrl($url);
    }

    /**
     * @return array{title: string, message: string, wechat_qr: string, wechat_id: string}
     */
    public function wechatChannelsContact(): array
    {
        $qr = trim((string) config('short_video.wechat_channels.qr', ''));

        if ($qr === '') {
            $qr = SiteSettings::mediaUrl((string) SiteSettings::get('donate_wechat_qr'));
        }

        if ($qr !== '' && ! preg_match('#^https?://#i', $qr)) {
            $qr = '/'.ltrim($qr, '/');
        }

        return [
            'title' => trim((string) config('short_video.wechat_channels.title', '扫码添加博主微信')),
            'message' => trim((string) config('short_video.wechat_channels.detail', '')),
            'wechat_qr' => $qr,
            'wechat_id' => trim((string) config('short_video.wechat_channels.wechat_id', '')),
        ];
    }

    protected function assertNotWechatChannels(string $url): void
    {
        if (! $this->isWechatChannelsUrl($url)) {
            return;
        }

        throw new WechatChannelsLinkException(
            (string) config(
                'short_video.wechat_channels.message',
                '检测到微信视频号链接，暂不支持在线自动去水印，请添加博主微信并发送链接，人工协助处理。',
            ),
            $this->wechatChannelsContact(),
        );
    }

    protected function isWechatChannelsUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = (string) parse_url($url, PHP_URL_PATH);

        if ($host === '') {
            return false;
        }

        $isWeixin = $host === 'weixin.qq.com' || str_ends_with($host, '.weixin.qq.com');

        if (! $isWeixin) {
            return false;
        }

        return preg_match('#^/sph/[\w-]+#i', $path) === 1;
    }

    /**
     * 根据链接识别平台。
     */
    public function detect(string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '') {
            return null;
        }

        foreach (self::PLATFORMS as $key => $platform) {
            foreach ($platform['hosts'] as $suffix) {
                if ($host === $suffix || str_ends_with($host, '.'.$suffix)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * 可被自动识别的平台（不含兜底实现）。
     *
     * @return array<string, string>
     */
    public static function supportedPlatforms(): array
    {
        $platforms = [];

        foreach (self::PLATFORMS as $key => $platform) {
            if ($platform['hosts'] === []) {
                continue;
            }

            $platforms[$key] = $platform['label'];
        }

        return $platforms;
    }

    /**
     * 解析器是否已配置 Cookie。
     */
    public function needsCookie(string $platform): bool
    {
        return (bool) (self::PLATFORMS[$platform]['cookie'] ?? false);
    }

    public function hasCookie(string $platform): bool
    {
        return filled((string) config("short_video.cookies.{$platform}"));
    }

    /**
     * 拆出 Cookie 里的字段名。
     *
     * @return list<string>
     */
    protected function cookieFields(string $platform): array
    {
        $names = [];

        foreach (explode(';', (string) config("short_video.cookies.{$platform}")) as $segment) {
            if (str_contains($segment, '=')) {
                $name = strtolower(trim(explode('=', $segment, 2)[0]));

                if ($name !== '') {
                    $names[] = $name;
                }
            }
        }

        return $names;
    }

    /**
     * 各平台 Cookie 的体检结果：是否配置、是否像登录态、命中和缺失哪些关键字段。
     *
     * @return array<string, array{label: string, configured: bool, login: bool, present: list<string>, missing: list<string>, hint: string}>
     */
    public function cookieStatus(): array
    {
        $status = [];

        foreach (self::COOKIE_FIELDS as $key => $fields) {
            $names = $this->cookieFields($key);
            $present = array_values(array_intersect($fields, $names));
            $missing = array_values(array_diff($fields, $names));
            $configured = $names !== [];

            $hint = match (true) {
                ! $configured => '未配置 Cookie，按游客身份解析',
                $present === [] => 'Cookie 只有 '.implode('、', $names)
                    .'，缺少登录态字段（'.implode(' / ', $missing).'），请登录后重新复制完整 Cookie',
                default => '已配置登录态 Cookie（'.implode('、', $present).'）',
            };

            $status[$key] = [
                'label' => self::PLATFORMS[$key]['label'],
                'configured' => $configured,
                'login' => $present !== [],
                'present' => $present,
                'missing' => $missing,
                'hint' => $hint,
            ];
        }

        return $status;
    }

    /**
     * 素材地址是否允许走本站代理。
     *
     * 只放行平台 CDN 的域名后缀，避免代理接口被当成任意转发使用。
     */
    public function isStreamableUrl(string $url): bool
    {
        if (preg_match('#^https?://#i', $url) !== 1) {
            return false;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        if ($host === '') {
            return false;
        }

        foreach ((array) config('short_video.stream_hosts', []) as $suffix) {
            $suffix = strtolower((string) $suffix);

            if ($suffix !== '' && ($host === $suffix || str_ends_with($host, '.'.$suffix))) {
                return true;
            }
        }

        return false;
    }

    /**
     * 生成带签名与有效期的预览代理地址（短 token，避免超长直链挤掉 query 中的 e/sig）。
     */
    public function streamUrl(string $url, ?int $ttl = null): ?string
    {
        return $this->signedStreamRoute($url, [], $ttl);
    }

    /**
     * @param  array<string, scalar|null>  $extraQuery
     */
    protected function signedStreamRoute(string $url, array $extraQuery = [], ?int $ttl = null): ?string
    {
        if (! $this->isStreamableUrl($url)) {
            return null;
        }

        $ttlSeconds = max(60, $ttl ?? (int) config('short_video.stream_ttl', 21600));
        $expires = now()->addSeconds($ttlSeconds)->timestamp;
        $token = Str::random(40);

        Cache::put(self::STREAM_CACHE_PREFIX.$token, $url, $ttlSeconds);

        return route('api.tools.short-video.stream', array_merge([
            't' => $token,
            'e' => $expires,
            'sig' => $this->streamSignatureForToken($token, $expires),
        ], $extraQuery));
    }

    /**
     * 从请求解析素材直链（token 或兼容旧版 url 参数）。
     */
    public function resolveStreamTarget(Request $request): ?string
    {
        $token = (string) $request->query('t', '');

        if ($token !== '') {
            $cached = Cache::get(self::STREAM_CACHE_PREFIX.$token);

            return is_string($cached) && $cached !== '' ? $cached : null;
        }

        $url = (string) $request->query('url', '');

        return $url !== '' ? $url : null;
    }

    /**
     * 校验预览代理请求：优先 token，其次旧版 url 签名。
     */
    public function verifyStreamAccess(Request $request): bool
    {
        $expires = (int) $request->query('e', 0);
        $signature = (string) $request->query('sig', '');
        $token = (string) $request->query('t', '');

        if ($token !== '') {
            return $this->verifyStreamToken($token, $expires, $signature);
        }

        $url = (string) $request->query('url', '');

        return $this->verifyStreamRequest($url, $expires, $signature);
    }

    public function verifyStreamToken(string $token, int $expires, string $signature): bool
    {
        if ($token === '' || $expires < now()->timestamp || $signature === '') {
            return false;
        }

        $url = Cache::get(self::STREAM_CACHE_PREFIX.$token);

        if (! is_string($url) || ! $this->isStreamableUrl($url)) {
            return false;
        }

        return hash_equals($this->streamSignatureForToken($token, $expires), $signature);
    }

    /**
     * 校验预览代理请求的签名与有效期（旧版：直链写在 query 里）。
     */
    public function verifyStreamRequest(string $url, int $expires, string $signature): bool
    {
        return $this->isStreamableUrl($url)
            && $expires >= now()->timestamp
            && $signature !== ''
            && hash_equals($this->streamSignature($url, $expires), $signature);
    }

    protected function streamSignatureForToken(string $token, int $expires): string
    {
        return substr(hash_hmac('sha256', $expires.'|t|'.$token, (string) config('app.key')), 0, 32);
    }

    protected function streamSignature(string $url, int $expires): string
    {
        return substr(hash_hmac('sha256', $expires.'|'.$url, (string) config('app.key')), 0, 32);
    }

    /**
     * 执行某个平台的解析，返回解码后的数组。
     *
     * @return array<string, mixed>
     */
    protected function run(string $key, string $url): array
    {
        $platform = self::PLATFORMS[$key];

        return $platform['driver'] === 'script'
            ? $this->runScript($platform['file'], $platform['function'], $url)
            : $this->runClass($platform['class'], $key, $url);
    }

    /**
     * 调用类解析器。
     *
     * @param  class-string  $class
     * @return array<string, mixed>
     */
    protected function runClass(string $class, string $key, string $url): array
    {
        if (! class_exists($class)) {
            throw new RuntimeException('解析器不可用（类不存在）：'.$class);
        }

        $cookie = $this->needsCookie($key) ? (string) config("short_video.cookies.{$key}") : '';
        $timeout = max(3, (int) config('short_video.timeout', 15));

        try {
            $raw = $this->withoutWarnings(function () use ($class, $cookie, $timeout, $url): mixed {
                $parser = str_contains($class, 'Kuaishou')
                    ? new $class($cookie, self::USER_AGENT, $timeout * 1000)
                    : new $class;

                if (method_exists($parser, 'setCookie')) {
                    $parser->setCookie($cookie);
                }

                if (method_exists($parser, 'analyze')) {
                    return $parser->analyze($url);
                }

                if (method_exists($parser, 'parse')) {
                    return $parser->parse($url);
                }

                throw new RuntimeException('解析器缺少 parse() / analyze() 方法。');
            });
        } catch (Throwable $exception) {
            report($exception);

            throw new RuntimeException('解析失败：解析器执行异常，可能平台接口已调整或网络不可达。');
        }

        return $this->decode($raw);
    }

    /**
     * 执行上游代码时抑制 PHP 警告。
     *
     * 上游项目是按「独立部署、直接输出 JSON」的脚本写的，部分分支会遇到空数组访问等
     * 警告；在 Laravel 中警告会被转换成异常从而中断解析，这里恢复成上游原本的行为，
     * 由 normalize() 统一判断结果是否可用。
     */
    protected function withoutWarnings(callable $callback): mixed
    {
        set_error_handler(static fn (): bool => true);

        try {
            return $callback();
        } finally {
            restore_error_handler();
        }
    }

    /**
     * 调用脚本式解析器（内置时已包装为可重复调用的 parse() 函数）。
     *
     * @return array<string, mixed>
     */
    protected function runScript(string $file, string $function, string $url): array
    {
        if (! function_exists($function)) {
            $path = app_path('Support/ShortVideo/Upstream/'.$file);

            if (! is_file($path)) {
                throw new RuntimeException('解析脚本不存在：'.basename($file));
            }

            // 内置时已把脚本主体包装为函数，引入文件只定义函数、不产生输出与副作用
            try {
                $this->withoutWarnings(function () use ($path): void {
                    require_once $path;
                });
            } catch (Throwable $exception) {
                report($exception);

                throw new RuntimeException('解析脚本加载失败：'.basename($file));
            }
        }

        if (! function_exists($function)) {
            throw new RuntimeException('解析脚本不可用：'.class_basename($function));
        }

        try {
            $output = $this->withoutWarnings(fn (): mixed => $function($url));
        } catch (Throwable $exception) {
            report($exception);

            throw new RuntimeException('解析失败：上游接口返回的数据与预期不符，可能平台接口已调整。');
        }

        if (trim((string) $output) === '') {
            throw new RuntimeException('解析脚本没有返回数据，可能是上游接口发生变化。');
        }

        return $this->decode($output);
    }

    /**
     * 把解析器返回的 JSON 字符串或数组解码为数组。
     *
     * @return array<string, mixed>
     */
    protected function decode(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        $decoded = json_decode((string) $raw, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('解析器返回的数据无法识别（非 JSON 结构）。');
        }

        return $decoded;
    }

    /**
     * 统一结果结构。
     *
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected function normalize(array $raw, string $key, string $url): array
    {
        $data = $raw['data'] ?? [];
        $code = (int) ($raw['code'] ?? 0);

        if (! is_array($data) || $data === [] || ! in_array($code, [0, 200], true)) {
            throw new RuntimeException($this->errorMessage($raw, $key, $url));
        }

        $durationMs = is_numeric($data['duration'] ?? null) ? (int) $data['duration'] : 0;

        $rawVideoUrl = (string) ($data['url'] ?? '');
        $videoUrl = $this->resolveVideoUrl($rawVideoUrl) ?? '';

        $images = $this->stringList($data['images'] ?? null);
        $livePhotos = $this->livePhotoList($data['live_photo'] ?? null);
        $title = trim((string) ($data['title'] ?? $data['desc'] ?? ''));
        $noteId = trim((string) ($data['note_id'] ?? ''));

        // 上游有时会返回 code=200 但内容全空（例如抖音兜底版拿不到作品），
        // 此时必须按失败处理，否则前端会显示「解析成功」却没有任何素材。
        if ($videoUrl === '' && $images === [] && $livePhotos === [] && $title === '') {
            throw new RuntimeException($this->emptyContentMessage($key, $url));
        }

        // 上游未标注类型时按数据推断
        $type = (string) ($data['type'] ?? '');

        if (! array_key_exists($type, self::TYPES)) {
            $type = match (true) {
                $videoUrl !== '' => 'video',
                $images !== [] => 'image',
                $livePhotos !== [] => 'live',
                default => 'unknown',
            };
        }

        $videoNote = match (true) {
            $videoUrl !== '' && $videoUrl !== $rawVideoUrl => '已还原平台原始地址（上游返回的是第三方代理地址，已作为备用地址保留）。',
            $videoUrl === '' && $rawVideoUrl !== '' => '未取到可用的视频直链：平台接口返回的地址不完整，通常是因为缺少有效的 Cookie 或该作品已失效。',
            default => null,
        };

        return [
            'platform' => $key,
            'platform_label' => self::PLATFORMS[$key]['label'],
            'type' => $type,
            'type_label' => self::TYPES[$type],
            'note_id' => $noteId,
            'title' => $title,
            'desc' => trim((string) ($data['desc'] ?? '')),
            'published_at' => trim((string) ($data['published_at'] ?? '')),
            'ip_location' => trim((string) ($data['ip_location'] ?? '')),
            'tags' => $this->stringList($data['tags'] ?? null),
            'stats' => $this->stats($data['stats'] ?? null),
            'author' => [
                'name' => (string) ($data['author']['name'] ?? ''),
                'id' => (string) ($data['author']['id'] ?? ''),
                'avatar' => (string) ($data['author']['avatar'] ?? ''),
                'url' => (string) ($data['author']['url'] ?? ''),
            ],
            'cover' => (string) ($data['cover'] ?? ''),
            'music' => [
                'title' => (string) ($data['music']['title'] ?? ''),
                'author' => (string) ($data['music']['author'] ?? ''),
                'url' => (string) ($data['music']['url'] ?? ''),
                'cover' => (string) ($data['music']['cover'] ?? ''),
            ],
            'duration' => $durationMs > 0 ? (int) round($durationMs / 1000) : 0,
            'duration_text' => $durationMs > 0 ? $this->durationText((int) round($durationMs / 1000)) : '',
            'video_url' => $videoUrl,
            'stream_url' => $videoUrl !== '' ? $this->streamUrl($videoUrl) : null,
            'backup_urls' => array_values(array_filter(array_merge(
                (array) ($data['video_backup'] ?? []),
                // 上游代理地址仅在成功还原出原始地址时才作为备用（否则它是无效地址）
                $videoUrl !== '' && $videoUrl !== $rawVideoUrl ? [$rawVideoUrl] : [],
            ))),
            'video_id' => (string) ($data['video_id'] ?? ''),
            'images' => $images,
            'image_items' => $this->imageItems($data['image_items'] ?? null, $images, $noteId),
            'live_photos' => $livePhotos,
            'source_url' => $url,
            'note' => $videoNote,
            'cookie' => $this->needsCookie($key) ? $this->hasCookie($key) : null,
            'parsed_at' => now()->toDateTimeString(),
        ];
    }

    /**
     * 只保留可用的字符串地址。
     *
     * 上游会把「当前为短视频解析模式」这类提示文案直接塞进 images 字段，
     * 直接 (array) 强转会让空结果看起来像是有图集，从而伪装成解析成功。
     *
     * @return list<string>
     */
    protected function stringList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            $value,
            static fn (mixed $item): bool => is_string($item) && trim($item) !== '',
        ));
    }

    /**
     * 互动数据：只保留字符串化的计数，缺省为空串。
     *
     * @return array<string, string>
     */
    protected function stats(mixed $value): array
    {
        $value = is_array($value) ? $value : [];
        $stats = [];

        foreach (['liked', 'collected', 'comments', 'shared'] as $key) {
            $stats[$key] = trim((string) ($value[$key] ?? ''));
        }

        return $stats;
    }

    /**
     * 结构化图片列表：序号 / 原图地址 / 宽高 / 实况视频 / 逐张下载地址。
     *
     * 老平台只给 images 字符串数组，这里统一补齐成同样的结构，
     * 前端只按一套数据渲染即可。
     *
     * @param  list<string>  $images
     * @return list<array<string, mixed>>
     */
    protected function imageItems(mixed $value, array $images, string $noteId): array
    {
        $items = [];

        if (is_array($value)) {
            foreach ($value as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $url = trim((string) ($item['url'] ?? ''));

                if (preg_match('#^https?://#i', $url) !== 1) {
                    continue;
                }

                $items[] = [
                    'index' => count($items) + 1,
                    'url' => $url,
                    'width' => (int) ($item['width'] ?? 0),
                    'height' => (int) ($item['height'] ?? 0),
                    'live' => filled($item['live'] ?? null) ? (string) $item['live'] : null,
                ];
            }
        }

        if ($items === []) {
            foreach ($images as $url) {
                $items[] = [
                    'index' => count($items) + 1,
                    'url' => $url,
                    'width' => 0,
                    'height' => 0,
                    'live' => null,
                ];
            }
        }

        foreach ($items as $index => $item) {
            $items[$index]['download_url'] = $this->imageDownloadUrl(
                (string) $item['url'],
                $this->imageFilename($noteId, (int) $item['index']),
            );
        }

        return $items;
    }

    /**
     * 单张图片的下载地址：仍走预览代理，额外带上 attachment 标记与文件名。
     */
    public function imageDownloadUrl(string $url, string $filename = ''): ?string
    {
        if (! $this->isStreamableUrl($url)) {
            return null;
        }

        return $this->signedStreamRoute($url, [
            'dl' => 1,
            'fn' => $filename !== '' ? $filename : 'image.jpg',
        ]);
    }

    /**
     * 图片文件名：笔记 ID + 序号，便于按笔记归档。
     */
    protected function imageFilename(string $noteId, int $index): string
    {
        $prefix = $noteId !== '' ? $noteId : 'xiaohongshu';

        return $prefix.'-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT).'.jpg';
    }

    /**
     * 实况图列表：只保留带图片地址的结构化条目。
     *
     * @return list<array<string, mixed>>
     */
    protected function livePhotoList(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(
            $value,
            static fn (mixed $item): bool => is_array($item) && filled($item['image'] ?? null),
        ));
    }

    /**
     * 兜底实现对应的主平台（用于给出与主平台一致的排查建议）。
     */
    protected function baseKey(string $key): string
    {
        return self::FALLBACK_OF[$key] ?? $key;
    }

    /**
     * 还原视频直链。
     *
     * 上游部分平台（如微博）会返回带第三方代理域名的地址，形如
     * https://api.bugpk.com/api/weibo?proxyurl=<base64>，这里解码出平台原始地址，
     * 避免把下载流量都交给上游作者的服务器；解码后不是有效地址时返回 null，
     * 表示「拿不到可用直链」，由上层给出可读说明。
     */
    protected function resolveVideoUrl(string $url): ?string
    {
        if ($url === '' || ! str_contains($url, 'proxyurl=')) {
            return $url === '' ? null : $url;
        }

        $query = (string) parse_url($url, PHP_URL_QUERY);

        if ($query === '') {
            return null;
        }

        parse_str($query, $params);
        $encoded = trim((string) ($params['proxyurl'] ?? ''));

        if ($encoded === '') {
            return null;
        }

        // base64 里的 + 会被 query 解析成空格，这里还原
        $decoded = base64_decode(strtr($encoded, ' ', '+'), true);

        if (! is_string($decoded) || $decoded === '') {
            return null;
        }

        $decoded = trim($decoded);

        // 协议相对地址（//host/path）
        if (str_starts_with($decoded, '//')) {
            $decoded = 'https:'.$decoded;
        }

        return preg_match('#^https?://[^\s]+$#i', $decoded) === 1 ? $decoded : null;
    }

    /**
     * 把上游的错误码/消息转换为可读提示。
     *
     * @param  array<string, mixed>  $raw
     */
    protected function errorMessage(array $raw, string $key, string $url = ''): string
    {
        $label = self::PLATFORMS[$key]['label'];
        $message = trim((string) ($raw['msg'] ?? ''));

        $hints = [
            201 => '请粘贴完整的分享链接。',
            400 => '请求参数有误，请检查链接是否完整。',
            404 => '未获取到内容，可能链接已失效、作品已删除或需要登录。',
            500 => '上游接口返回异常，请稍后重试。',
        ];

        $code = (int) ($raw['code'] ?? 0);

        if ($message !== '' && ! in_array($message, ['解析成功', 'success', 'ok'], true)) {
            $suffix = $hints[$code] ?? '';

            return "{$label}解析失败：{$message}".($suffix !== '' ? "（{$suffix}）" : '').$this->linkHints($key, $url);
        }

        $base = $this->baseKey($key);
        $hint = $this->needsCookie($base) && ! $this->hasCookie($base)
            ? '，该平台建议在 .env 中配置对应的 Cookie 后再试'
            : '';

        return "{$label}解析失败，未取到内容{$hint}。".$this->linkHints($key, $url);
    }

    /**
     * 接口返回 200 但内容为空时的提示。
     */
    protected function emptyContentMessage(string $key, string $url): string
    {
        return self::PLATFORMS[$key]['label'].'解析失败：接口没有返回可用的素材。'.$this->linkHints($key, $url);
    }

    /**
     * 针对平台与链接形态给出可操作的排查建议。
     *
     * 实测结论：抖音的 Cookie 必须带登录态字段；小红书必须使用 App 分享出来的
     * 带 xsec_token 的链接，浏览器地址栏的 /explore/xxx 直链拿不到笔记数据。
     */
    protected function linkHints(string $key, string $url): string
    {
        $hints = [];
        $base = $this->baseKey($key);
        $status = $this->cookieStatus()[$base] ?? null;

        if ($status !== null) {
            if ($status['configured'] && ! $status['login']) {
                $hints[] = $status['hint'].'。';
            } elseif (! $status['configured'] && $this->needsCookie($base)) {
                $hints[] = '该平台未配置 Cookie，请在 .env 中填写登录后的完整 Cookie。';
            }
        }

        // 短链（xhslink.com / xhslink.cn）本身就是 App 分享出来的，跳转后自带 xsec_token，不必再提示
        $isShortLink = (bool) preg_match('#(^|\.)xhslink\.(com|cn)$#i', (string) parse_url($url, PHP_URL_HOST))
            || str_contains(strtolower($url), 'xhslink.');

        if ($base === 'xiaohongshu' && ! $isShortLink && ! str_contains($url, 'xsec_token')) {
            $hints[] = '小红书需要用 App 的「分享 → 复制链接」（链接里带 xsec_token），'
                .'浏览器地址栏复制的 /explore/xxx 直链拿不到内容。';
        }

        if ($base === 'douyin' && $status !== null && $status['configured'] && ! $status['login']) {
            $hints[] = '抖音的登录态字段通常是 sessionid / sessionid_ss / odin_tt，'
                .'登录 https://www.douyin.com 后在开发者工具的「请求头 → cookie」里整段复制。';
        }

        return $hints === [] ? '' : ' '.implode(' ', $hints);
    }

    /**
     * 秒 → 时:分:秒。
     */
    protected function durationText(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rest = $seconds % 60;

        return $hours > 0
            ? sprintf('%d:%02d:%02d', $hours, $minutes, $rest)
            : sprintf('%02d:%02d', $minutes, $rest);
    }

    /**
     * 校验并整理链接。
     */
    protected function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            throw new InvalidArgumentException('请输入短视频分享链接。');
        }

        if (mb_strlen($url) > self::MAX_URL_LENGTH) {
            throw new InvalidArgumentException('链接过长，请粘贴平台分享出来的原始链接。');
        }

        // 兼容整段分享文案：从文本中提取链接，并去掉尾随的中文标点
        if (preg_match('#https?://[^\s]+#i', $url, $matched)) {
            $url = (string) preg_replace('#[^\x21-\x7E]+$#', '', $matched[0]);
            $url = rtrim($url, '.,;:!?)]}\'">');
        }

        // 兼容不带协议的分享文本
        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        if (parse_url($url, PHP_URL_HOST) === null) {
            throw new InvalidArgumentException('链接格式不正确，请粘贴完整的分享链接。');
        }

        return $url;
    }

    /**
     * @return list<string>
     */
    protected function supportedLabels(): array
    {
        return array_values($this->supportedPlatforms());
    }
}
