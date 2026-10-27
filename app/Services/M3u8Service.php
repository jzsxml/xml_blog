<?php

namespace App\Services;

use App\Support\PublicUrlGuard;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

/**
 * m3u8 解析与代理。
 *
 * 浏览器直接请求第三方 m3u8 / ts 会被 CORS 拦掉，所以由本站代抓：
 * - 播放列表 / 密钥读进内存后返回；
 * - 分片交给控制器按流转发；
 * - 所有代理地址都带 HMAC 签名与有效期。
 *
 * 安全：所有目标地址（含每一跳重定向）都过 PublicUrlGuard，只允许公网 http/https。
 */
class M3u8Service
{
    public const KIND_PLAYLIST = 'playlist';

    public const KIND_SEGMENT = 'segment';

    public const KIND_KEY = 'key';

    private PublicUrlGuard $guard;

    public function __construct(?PublicUrlGuard $guard = null)
    {
        $this->guard = $guard ?? PublicUrlGuard::fromConfig();
    }

    /**
     * 解析 m3u8：master 返回清晰度列表，媒体列表返回分片与加密信息。
     *
     * @return array<string, mixed>
     */
    public function parse(string $url): array
    {
        $this->assertEnabled();

        $fetched = $this->fetchText($this->guard->normalize($url), (int) config('tool_m3u8.max_playlist_bytes', 4 * 1024 * 1024));

        return $this->analyze($fetched['url'], $fetched['body']);
    }

    /**
     * 代理播放列表：把所有资源地址改写成本站签名地址，供 hls.js 直接播放。
     */
    public function playlist(string $url): string
    {
        $this->assertEnabled();

        $fetched = $this->fetchText($url, (int) config('tool_m3u8.max_playlist_bytes', 4 * 1024 * 1024));

        return $this->rewritePlaylist($fetched['body'], $fetched['url']);
    }

    /**
     * 抓取密钥（AES-128 的 16 字节 key 等）。
     */
    public function key(string $url): string
    {
        $this->assertEnabled();

        return $this->fetchText($url, 64 * 1024)['body'];
    }

    /**
     * 校验分片地址并跟随重定向，返回可直接连接的最终地址。
     *
     * @return array{url: string, type: string, length: ?string, host: string, port: int, ip: ?string}
     */
    public function mediaTarget(string $url): array
    {
        $this->assertEnabled();

        return Cache::remember('m3u8-target:'.md5($url), 300, function () use ($url): array {
            $current = $url;
            $maxRedirects = (int) config('tool_m3u8.max_redirects', 5);

            for ($hop = 0; $hop <= $maxRedirects; $hop++) {
                $guard = $this->guard->assert($current);
                $headers = $this->probeHeaders($current, $guard);

                if ($headers['status'] >= 300 && $headers['status'] < 400 && $headers['location'] !== '') {
                    $current = $this->guard->absolute($current, $headers['location']);

                    continue;
                }

                if ($headers['status'] < 200 || $headers['status'] >= 400) {
                    throw new InvalidArgumentException('分片地址返回 HTTP '.$headers['status'].'，可能直链已过期。');
                }

                return [
                    'url' => $current,
                    'type' => $headers['type'],
                    'length' => $headers['length'],
                    'host' => $guard['host'],
                    'port' => $guard['port'],
                    'ip' => $guard['ip'],
                ];
            }

            throw new InvalidArgumentException('重定向次数过多，已停止。');
        });
    }

    /**
     * 签名校验（分片 / 播放列表 / 密钥共用一套）。
     */
    public function verify(string $kind, string $url, int $expires, string $signature): bool
    {
        return $expires >= now()->timestamp
            && $signature !== ''
            && hash_equals($this->sign($kind, $url, $expires), $signature);
    }

    public function signedUrl(string $kind, string $url): string
    {
        $expires = now()->addSeconds((int) config('tool_m3u8.sign_ttl', 21600))->timestamp;

        return route('api.tools.m3u8.'.$kind, [
            'u' => $url,
            'e' => $expires,
            's' => $this->sign($kind, $url, $expires),
        ]);
    }

    /**
     * 把播放列表里的资源地址全部改写成本站代理地址。
     */
    public function rewritePlaylist(string $content, string $baseUrl): string
    {
        $isMaster = (bool) preg_match('/#EXT-X-STREAM-INF/i', $content);
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $trim = trim($line);

            if ($trim === '') {
                $result[] = $line;

                continue;
            }

            if (str_starts_with($trim, '#')) {
                $result[] = $this->rewriteTag($line, $baseUrl);

                continue;
            }

            // master 里的裸地址是子播放列表，媒体列表里的裸地址是分片
            $result[] = $this->signedUrl(
                $isMaster ? self::KIND_PLAYLIST : self::KIND_SEGMENT,
                $this->guard->absolute($baseUrl, $trim),
            );
        }

        return implode("\n", $result);
    }

    /**
     * @param  array{status: int, type: string, length: ?string, location: string}  $headers
     */
    protected function rewriteTag(string $line, string $baseUrl): string
    {
        $upper = strtoupper($line);

        $kind = match (true) {
            str_starts_with($upper, '#EXT-X-KEY') => self::KIND_KEY,
            str_starts_with($upper, '#EXT-X-MAP') => self::KIND_SEGMENT,
            str_starts_with($upper, '#EXT-X-MEDIA:') => self::KIND_PLAYLIST,
            str_starts_with($upper, '#EXT-X-I-FRAME-STREAM-INF') => self::KIND_PLAYLIST,
            str_starts_with($upper, '#EXT-X-PART'), str_starts_with($upper, '#EXT-X-PRELOAD-HINT') => self::KIND_SEGMENT,
            default => null,
        };

        if ($kind === null) {
            return $line;
        }

        $rewritten = preg_replace_callback('/URI="([^"]+)"/i', function (array $matches) use ($baseUrl, $kind): string {
            return 'URI="'.$this->signedUrl($kind, $this->guard->absolute($baseUrl, $matches[1])).'"';
        }, $line);

        return $rewritten ?? $line;
    }

    /**
     * 解析播放列表内容。
     *
     * @return array<string, mixed>
     */
    protected function analyze(string $source, string $content): array
    {
        if (! str_contains($content, '#EXTM3U')) {
            throw new InvalidArgumentException('这个地址不是有效的 m3u8 播放列表（缺少 #EXTM3U 标记），请确认是播放地址而不是网页地址。');
        }

        return preg_match('/#EXT-X-STREAM-INF/i', $content)
            ? $this->analyzeMaster($source, $content)
            : $this->analyzeMedia($source, $content);
    }

    /**
     * master 播放列表：返回可选清晰度。
     *
     * @return array<string, mixed>
     */
    protected function analyzeMaster(string $source, string $content): array
    {
        $variants = [];
        $attributes = null;

        foreach (preg_split('/\r\n|\r|\n/', $content) ?: [] as $line) {
            $trim = trim($line);

            if ($trim === '') {
                continue;
            }

            if (str_starts_with($trim, '#EXT-X-STREAM-INF')) {
                $attributes = $this->parseAttributes(substr($trim, (int) strpos($trim, ':') + 1));

                continue;
            }

            if (str_starts_with($trim, '#')) {
                continue;
            }

            $child = $this->guard->absolute($source, $trim);
            $variant = [
                'url' => $child,
                'bandwidth' => (int) ($attributes['BANDWIDTH'] ?? 0),
                'resolution' => (string) ($attributes['RESOLUTION'] ?? ''),
                'codecs' => (string) ($attributes['CODECS'] ?? ''),
                'proxy' => $this->signedUrl(self::KIND_PLAYLIST, $child),
            ];
            $variant['label'] = $this->variantLabel($variant);

            $variants[] = $variant;
            $attributes = null;
        }

        if ($variants === []) {
            throw new InvalidArgumentException('播放列表里没有找到可用的清晰度。');
        }

        usort($variants, fn (array $a, array $b): int => $b['bandwidth'] <=> $a['bandwidth']);

        return [
            'type' => 'master',
            'source' => $source,
            'variants' => $variants,
        ];
    }

    /**
     * 媒体播放列表：返回分片、时长、加密与 init 段信息。
     *
     * @return array<string, mixed>
     */
    protected function analyzeMedia(string $source, string $content): array
    {
        $segments = [];
        $duration = 0.0;
        $sequence = 0;
        $encryption = null;
        $map = null;
        $pendingDuration = 0.0;
        $maxSegments = (int) config('tool_m3u8.max_segments', 5000);

        foreach (preg_split('/\r\n|\r|\n/', $content) ?: [] as $line) {
            $trim = trim($line);

            if ($trim === '') {
                continue;
            }

            if (str_starts_with($trim, '#EXT-X-MEDIA-SEQUENCE')) {
                $sequence = (int) trim(substr($trim, (int) strpos($trim, ':') + 1));

                continue;
            }

            if (str_starts_with($trim, '#EXT-X-KEY')) {
                $attributes = $this->parseAttributes(substr($trim, (int) strpos($trim, ':') + 1));
                $method = strtoupper((string) ($attributes['METHOD'] ?? 'NONE'));

                if ($method === 'NONE' || $method === '') {
                    $encryption = null;

                    continue;
                }

                $uri = (string) ($attributes['URI'] ?? '');
                $keyUrl = $uri !== '' ? $this->guard->absolute($source, $uri) : '';

                $encryption = [
                    'method' => $method,
                    'key_url' => $keyUrl,
                    'key_proxy' => $keyUrl !== '' ? $this->signedUrl(self::KIND_KEY, $keyUrl) : '',
                    'iv' => strtoupper((string) ($attributes['IV'] ?? '')),
                ];

                continue;
            }

            if (str_starts_with($trim, '#EXT-X-MAP')) {
                $attributes = $this->parseAttributes(substr($trim, (int) strpos($trim, ':') + 1));
                $uri = (string) ($attributes['URI'] ?? '');

                if ($uri !== '') {
                    $mapUrl = $this->guard->absolute($source, $uri);
                    $map = [
                        'url' => $mapUrl,
                        'proxy' => $this->signedUrl(self::KIND_SEGMENT, $mapUrl),
                        'byterange' => (string) ($attributes['BYTERANGE'] ?? ''),
                    ];
                }

                continue;
            }

            if (str_starts_with($trim, '#EXTINF')) {
                $pendingDuration = (float) trim(explode(',', substr($trim, (int) strpos($trim, ':') + 1))[0]);

                continue;
            }

            // BYTERANGE 会让多个分片共用同一个文件地址，需要按字节区间取，暂不支持
            if (str_starts_with($trim, '#EXT-X-BYTERANGE')) {
                throw new InvalidArgumentException('该播放列表使用 BYTERANGE 分片，暂不支持下载。');
            }

            if (str_starts_with($trim, '#')) {
                continue;
            }

            if (count($segments) >= $maxSegments) {
                throw new InvalidArgumentException('播放列表分片过多（超过 '.$maxSegments.' 个），已停止解析。');
            }

            $segmentUrl = $this->guard->absolute($source, $trim);

            $segments[] = [
                'url' => $segmentUrl,
                'proxy' => $this->signedUrl(self::KIND_SEGMENT, $segmentUrl),
                'duration' => $pendingDuration,
                'sequence' => $sequence + count($segments),
                'encrypted' => $encryption !== null,
            ];

            $duration += $pendingDuration;
            $pendingDuration = 0.0;
        }

        if ($segments === []) {
            throw new InvalidArgumentException('播放列表里没有分片，可能是直播流已结束或链接已失效。');
        }

        return [
            'type' => 'media',
            'source' => $source,
            'playlist_proxy' => $this->signedUrl(self::KIND_PLAYLIST, $source),
            'segments' => $segments,
            'count' => count($segments),
            'duration' => round($duration, 1),
            'encrypted' => $encryption !== null,
            'encryption' => $encryption,
            'map' => $map,
            'extension' => $map !== null ? 'mp4' : 'ts',
            // 没有 ENDLIST 说明是直播 / 滚动窗口，只能下载当前这一段
            'live' => ! str_contains($content, '#EXT-X-ENDLIST'),
        ];
    }

    /**
     * @param  array{url: string, bandwidth: int, resolution: string, codecs: string}  $variant
     */
    protected function variantLabel(array $variant): string
    {
        $resolution = $variant['resolution'] !== '' ? $variant['resolution'] : '未知分辨率';
        $bandwidth = $variant['bandwidth'] > 0 ? round($variant['bandwidth'] / 1000).' kbps' : '';

        return trim($resolution.' '.$bandwidth);
    }

    /**
     * 解析 `KEY=VALUE,KEY="VA,LUE"` 形式的属性串。
     *
     * @return array<string, string>
     */
    protected function parseAttributes(string $input): array
    {
        $attributes = [];

        if (preg_match_all('/([A-Z0-9-]+)=("[^"]*"|[^,]*)/i', $input, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $value = trim($match[2]);

                if (str_starts_with($value, '"') && str_ends_with($value, '"')) {
                    $value = substr($value, 1, -1);
                }

                $attributes[strtoupper($match[1])] = $value;
            }
        }

        return $attributes;
    }

    /**
     * 抓取文本类资源（播放列表 / 密钥），每一跳重定向都重新校验。
     *
     * @return array{body: string, type: string, url: string}
     */
    protected function fetchText(string $url, int $maxBytes): array
    {
        $current = $url;
        $maxRedirects = (int) config('tool_m3u8.max_redirects', 5);

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $guard = $this->guard->assert($current);
            [$status, $headers, $body] = $this->request($current, $guard, $maxBytes);

            if ($status >= 300 && $status < 400 && $headers['location'] !== '') {
                $current = $this->guard->absolute($current, $headers['location']);

                continue;
            }

            if ($status >= 400) {
                throw new InvalidArgumentException('目标地址返回 HTTP '.$status.'，可能链接已失效或需要登录。');
            }

            if (trim($body) === '') {
                throw new InvalidArgumentException('目标地址返回了空内容，可能直链已过期。');
            }

            return ['body' => $body, 'type' => $headers['type'], 'url' => $current];
        }

        throw new InvalidArgumentException('重定向次数过多，已停止。');
    }

    /**
     * 只取响应头的探测（用于分片转发的最终地址解析）。
     *
     * @param  array{host: string, port: int, ip: ?string}  $guard
     * @return array{status: int, type: string, length: ?string, location: string}
     */
    protected function probeHeaders(string $url, array $guard): array
    {
        $result = $this->request($url, $guard, 2048, true);

        return [
            'status' => $result[0],
            'type' => $result[1]['type'],
            'length' => $result[1]['length'],
            'location' => $result[1]['location'],
        ];
    }

    /**
     * 发起一次受控请求。
     *
     * @param  array{host: string, port: int, ip: ?string}  $guard
     * @return array{0: int, 1: array{type: string, length: ?string, location: string}, 2: string}
     */
    protected function request(string $url, array $guard, int $maxBytes, bool $headersOnly = false): array
    {
        $headers = ['content-type' => '', 'content-length' => null, 'location' => ''];
        $body = '';
        $status = 0;

        $ch = curl_init($url);

        $options = [
            CURLOPT_HTTPHEADER => [
                'User-Agent: '.(string) config('tool_m3u8.user_agent'),
                'Accept: */*',
                'Accept-Encoding: identity',
            ],
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => (int) config('tool_m3u8.connect_timeout', 5),
            CURLOPT_TIMEOUT => (int) config('tool_m3u8.timeout', 20),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers, &$status): int {
                $trim = trim($line);

                if (stripos($trim, 'HTTP/') === 0) {
                    $status = (int) (explode(' ', $trim)[1] ?? 0);

                    return strlen($line);
                }

                if ($trim === '' || ! str_contains($trim, ':')) {
                    return strlen($line);
                }

                [$name, $value] = explode(':', $trim, 2);
                $name = strtolower(trim($name));
                $value = trim($value);

                if (in_array($name, ['content-type', 'content-length', 'location'], true)) {
                    $headers[$name] = $value;
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$body, $maxBytes): int {
                $body .= $chunk;

                return strlen($body) > $maxBytes ? -1 : strlen($chunk);
            },
        ];

        if ($headersOnly) {
            $options[CURLOPT_NOBODY] = true;
        }

        if ($guard['ip'] !== null && defined('CURLOPT_RESOLVE')) {
            $options[CURLOPT_RESOLVE] = [sprintf('%s:%d:%s', $guard['host'], $guard['port'], $guard['ip'])];
        }

        curl_setopt_array($ch, $options);
        curl_exec($ch);

        if ($status === 0) {
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }

        $error = curl_error($ch);
        curl_close($ch);

        // HEAD 被拒（405 等）时回退成只读少量字节的 GET
        if ($headersOnly && $status >= 400) {
            return $this->request($url, $guard, 1024, false);
        }

        if ($error !== '' && $status === 0) {
            throw new InvalidArgumentException('无法访问目标地址：'.mb_substr($error, 0, 120));
        }

        return [$status, [
            'type' => (string) ($headers['content-type'] ?? ''),
            'length' => $headers['content-length'] ?? null,
            'location' => (string) ($headers['location'] ?? ''),
        ], $body];
    }

    protected function sign(string $kind, string $url, int $expires): string
    {
        return substr(hash_hmac('sha256', $expires.'|'.$kind.'|'.$url, (string) config('app.key')), 0, 32);
    }

    protected function assertEnabled(): void
    {
        if (! (bool) config('tool_m3u8.enabled', true)) {
            throw new InvalidArgumentException('m3u8 解析功能已关闭，请联系站长。');
        }
    }
}
