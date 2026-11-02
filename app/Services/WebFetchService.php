<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Number;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

/**
 * 服务端网页抓取：网页源代码查看与模拟爬虫访问。
 *
 * 安全考虑（这是唯一一个能由访客指定目标地址的服务端请求，必须做限制）：
 *  1. 只用 http / https；
 *  2. 目标域名解析出的每个 IP 都不能是内网 / 回环 / 链路本地 / 保留地址（防 SSRF）；
 *  3. 重定向手动处理，每一跳都重新校验，禁止从公网跳到内网；
 *  4. 只读取配置上限内的字节数，避免被当作下载器。
 */
final class WebFetchService
{
    /**
     * 常见 User-Agent 预设，模拟不同爬虫 / 客户端的访问效果。
     */
    public const PRESETS = [
        'browser' => [
            'label' => '普通浏览器（Chrome）',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
        ],
        'mobile' => [
            'label' => '手机浏览器（iPhone Safari）',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.5 Mobile/15E148 Safari/604.1',
        ],
        'wechat' => [
            'label' => '微信内置浏览器',
            'user_agent' => 'Mozilla/5.0 (Linux; Android 14; Pixel 8 Build/AP1A) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/122.0 Mobile Safari/537.36 MicroMessenger/8.0.49.2600(0x28003151) WeChat/arm64 Weixin NetType/WIFI Language/zh_CN ABI/arm64',
        ],
        'baidu' => [
            'label' => '百度蜘蛛 Baiduspider',
            'user_agent' => 'Mozilla/5.0 (compatible; Baiduspider/2.0; +http://www.baidu.com/search/spider.html)',
        ],
        'google' => [
            'label' => 'Googlebot',
            'user_agent' => 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)',
        ],
        'bing' => [
            'label' => 'Bingbot',
            'user_agent' => 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)',
        ],
        'sogou' => [
            'label' => '搜狗蜘蛛 Sogou web spider',
            'user_agent' => 'Sogou web spider/4.0(+http://www.sogou.com/docs/help/webmasters.htm#07)',
        ],
        'so360' => [
            'label' => '360 蜘蛛 360Spider',
            'user_agent' => 'Mozilla/5.0 (compatible; 360Spider/2.0; +http://www.so.com/help/help_3_2.html)',
        ],
        'bytespider' => [
            'label' => '字节蜘蛛 Bytespider',
            'user_agent' => 'Mozilla/5.0 (compatible; Bytespider; spider-feedback@bytedance.com)',
        ],
        'curl' => [
            'label' => 'curl 命令行',
            'user_agent' => 'curl/8.5.0',
        ],
    ];

    /**
     * 不允许访客自定义的请求头（避免被用来伪造源站信息或影响连接行为）。
     */
    private const BLOCKED_HEADERS = [
        'host', 'content-length', 'connection', 'transfer-encoding',
        'upgrade', 'proxy-authorization', 'proxy-connection',
        // 禁止伪造来源信息，避免被用来影响目标站的访问控制/日志
        'x-forwarded-for', 'x-forwarded-host', 'x-forwarded-proto',
        'x-real-ip', 'forwarded', 'via',
    ];

    private const CONTENT_LANGUAGE = 'zh-CN,zh;q=0.9,en;q=0.8';

    /**
     * 预设列表（供前台下拉框使用）。
     *
     * @return array<int, array{key: string, label: string, user_agent: string}>
     */
    public function presets(): array
    {
        return collect(self::PRESETS)
            ->map(fn (array $preset, string $key) => [
                'key' => $key,
                'label' => $preset['label'],
                'user_agent' => $preset['user_agent'],
            ])
            ->values()
            ->all();
    }

    /**
     * 抓取目标地址。
     *
     * @param  array{method?: string, user_agent?: string, user_agent_preset?: string, headers?: string, follow_redirects?: bool, timeout?: int}  $options
     * @return array<string, mixed>
     */
    public function fetch(string $url, array $options = []): array
    {
        if (! (bool) config('tool_fetch.enabled', true)) {
            throw new InvalidArgumentException('网页抓取功能已关闭，请联系站长。');
        }

        $method = strtoupper((string) ($options['method'] ?? 'GET'));
        $method = in_array($method, ['GET', 'HEAD'], true) ? $method : 'GET';

        $follow = (bool) ($options['follow_redirects'] ?? true);
        $timeout = max(3, min(60, (int) ($options['timeout'] ?? config('tool_fetch.timeout', 15))));
        $maxBytes = (int) config('tool_fetch.max_bytes', 2 * 1024 * 1024);
        $maxRedirects = $follow ? (int) config('tool_fetch.max_redirects', 5) : 0;
        $maxRedirects = max(0, min(10, $maxRedirects));

        $preset = (string) ($options['user_agent_preset'] ?? 'browser');
        $customUserAgent = trim((string) ($options['user_agent'] ?? ''));
        $presetData = self::PRESETS[$preset] ?? self::PRESETS['browser'];
        $userAgent = $customUserAgent !== '' ? $customUserAgent : $presetData['user_agent'];
        $userAgentLabel = $customUserAgent !== ''
            ? '自定义'
            : ($presetData['label'] ?? '普通浏览器（Chrome）');

        $requestHeaders = $this->buildHeaders($userAgent, (string) ($options['headers'] ?? ''));
        $current = $this->normalizeUrl($url);
        $redirects = [];
        $elapsedMs = 0;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            // 返回校验通过的 host/port/IP，用于把连接钉到已校验的公网 IP，
            // 避免「校验时解析到公网、连接时重新解析到内网」的 DNS 重绑定攻击。
            $guard = $this->assertFetchableUrl($current);

            $startedAt = microtime(true);

            $options = [
                'allow_redirects' => false,
                'http_errors' => false,
                'verify' => true,
            ];

            // 注意：Guzzle 在 allow_url_fopen=On 时会把 stream => true 的请求交给 StreamHandler，
            // 而 StreamHandler 不接受 curl 选项，会直接抛
            // 「Passing the "curl" request option to the stream handler is not supported」。
            // 所以「钉 IP 的 curl 选项」与「stream 流式读取」只能二选一，优先保证 SSRF 防护。
            if ($guard['ip'] !== null && defined('CURLOPT_RESOLVE')) {
                $options['curl'] = [
                    CURLOPT_RESOLVE => [sprintf('%s:%d:%s', $guard['host'], $guard['port'], $guard['ip'])],
                ];
            } else {
                $options['stream'] = true;
            }

            // 非流式读取时响应体会整段落进内存，这里在拿到响应头时先按 Content-Length 拦一道，
            // 避免有人拿这个接口去抓几百 MB 的视频把 PHP 进程撑爆。
            $options['on_headers'] = function ($response) use ($maxBytes): void {
                $length = (int) ($response->getHeaderLine('Content-Length') ?: 0);

                if ($length > $maxBytes * 8) {
                    throw new InvalidArgumentException('目标响应体过大（'.Number::fileSize($length, 1).'），已停止抓取。');
                }
            };

            try {
                $response = Http::withHeaders($requestHeaders)
                    ->timeout($timeout)
                    ->connectTimeout((int) config('tool_fetch.connect_timeout', 5))
                    ->withOptions($options)
                    ->send($method, $current);
            } catch (ConnectionException $exception) {
                throw new InvalidArgumentException($this->describeConnectionError($exception, $current));
            } catch (Throwable $exception) {
                // on_headers 里抛的尺寸提示会被 Guzzle 包一层，这里拆出来原样返回给访客
                if ($exception->getPrevious() instanceof InvalidArgumentException) {
                    throw $exception->getPrevious();
                }

                throw new InvalidArgumentException('抓取失败：'.$exception->getMessage());
            }

            $elapsedMs += (int) round((microtime(true) - $startedAt) * 1000);
            $status = $response->status();
            $location = (string) $response->header('Location');

            if ($follow && $location !== '' && in_array($status, [301, 302, 303, 307, 308], true)) {
                $this->closeStream($response);

                $next = $this->absoluteUrl($current, $location);
                $redirects[] = ['status' => $status, 'from' => $current, 'to' => $next];
                $current = $next;

                // 303 与 301/302 之后的 POST 会被浏览器改成 GET，这里只有 GET / HEAD，保持方法不变
                continue;
            }

            return $this->buildPayload($current, $method, $requestHeaders, $userAgent, $userAgentLabel, $response, $redirects, $elapsedMs, $maxBytes, $timeout, $follow);
        }

        throw new InvalidArgumentException('重定向次数过多（超过 '.$maxRedirects.' 次），已停止抓取。');
    }

    /**
     * 把抓取结果整理成前台需要的结构。
     *
     * @param  array<string, string>  $requestHeaders
     * @param  array<int, array{status: int, from: string, to: string}>  $redirects
     * @return array<string, mixed>
     */
    private function buildPayload(
        string $url,
        string $method,
        array $requestHeaders,
        string $userAgent,
        string $userAgentLabel,
        Response $response,
        array $redirects,
        int $elapsedMs,
        int $maxBytes,
        int $timeout,
        bool $follow,
    ): array {
        $psr = $response->toPsrResponse();
        [$body, $truncated, $size] = $this->readBody($psr->getBody(), $maxBytes);

        $contentType = (string) $response->header('Content-Type');
        [$kind, $kindLabel] = $this->detectKind($contentType);
        $charset = $this->detectCharset($contentType, $body);
        $converted = false;

        if ($kind !== 'binary' && $charset !== '' && ! in_array(strtolower($charset), ['utf-8', 'utf8'], true)) {
            $body = $this->toUtf8($body, $charset);
            $converted = true;
        }

        $body = $kind === 'binary' ? null : $this->stripBom($body);
        $status = $psr->getStatusCode();

        return [
            'url' => $url,
            'request' => [
                'url' => $url,
                'method' => $method,
                'user_agent' => $userAgent,
                'user_agent_label' => $userAgentLabel,
                'follow_redirects' => $follow,
                'timeout' => $timeout,
                'headers' => $this->headerPairs($requestHeaders),
            ],
            'response' => [
                'status' => $status,
                'status_text' => SymfonyResponse::$statusTexts[$status] ?? '',
                'ok' => $status >= 200 && $status < 400,
                'elapsed_ms' => $elapsedMs,
                'size' => $size,
                'size_text' => Number::fileSize($size, 1),
                'truncated' => $truncated,
                'content_type' => $contentType !== '' ? $contentType : '未声明',
                'kind' => $kind,
                'kind_label' => $kindLabel,
                'charset' => $charset !== '' ? strtoupper($charset) : '未知',
                'charset_converted' => $converted,
                'redirects' => $redirects,
                'redirect_count' => count($redirects),
                'headers' => $this->responseHeaderPairs($psr->getHeaders()),
                'body' => $body,
                'title' => $body === null ? null : $this->extractTitle($body),
                'stats' => $body === null ? null : $this->analyze($body, $kind),
            ],
        ];
    }

    /**
     * 组装请求头：默认带上常见的浏览器头，再合并访客自定义（屏蔽危险头）。
     *
     * @return array<string, string>
     */
    private function buildHeaders(string $userAgent, string $extra): array
    {
        $headers = [
            'User-Agent' => $userAgent,
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'Accept-Language' => self::CONTENT_LANGUAGE,
            'Cache-Control' => 'no-cache',
            'Pragma' => 'no-cache',
        ];

        foreach (preg_split('/\r\n|\r|\n/', $extra) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $line, 2);
            $name = trim($name);
            $value = trim($value);

            if ($name === '' || in_array(strtolower($name), self::BLOCKED_HEADERS, true)) {
                continue;
            }

            $headers[$name] = mb_substr($value, 0, 1000);
        }

        return $headers;
    }

    /**
     * 补全协议（未写协议时默认 https）。
     */
    private function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            throw new InvalidArgumentException('请填写需要抓取的网址。');
        }

        // 只有完全没写协议时才补 https，其他协议（ftp:// 等）留给后面的校验报错
        if (! preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        if (mb_strlen($url) > 2048) {
            throw new InvalidArgumentException('网址过长（最多 2048 个字符）。');
        }

        return $url;
    }

    /**
     * 校验目标地址：协议、端口与解析出的 IP 是否可访问。
     *
     * @return array{host: string, port: int, ip: ?string} 已校验的 host / 端口 / 可钉住的公网 IPv4
     */
    private function assertFetchableUrl(string $url): array
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            throw new InvalidArgumentException('网址格式不正确，请检查后重试。');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('只支持 http 与 https 协议的地址。');
        }

        // IPv6 字面量会带方括号（[::1]），去掉后再按 IP 校验
        $host = trim((string) $parts['host'], '[]');
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        $allowedPorts = (array) config('tool_fetch.allowed_ports', []);

        if ($allowedPorts !== [] && ! in_array($port, $allowedPorts, true)) {
            throw new InvalidArgumentException(sprintf(
                '端口 %d 不在允许范围内（可访问端口：%s）。',
                $port,
                implode('、', $allowedPorts),
            ));
        }

        $ips = $this->resolveIps($host);

        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new InvalidArgumentException('出于安全考虑，不能抓取内网、回环或保留地址（'.$host.' → '.$ip.'）。');
            }
        }

        // host 本身就是 IP 时无需再钉；域名则优先钉一个已校验的 IPv4，
        // 让 curl 直接连接该 IP，避免第二次 DNS 解析被重绑定到内网。
        $pin = null;

        if (! filter_var($host, FILTER_VALIDATE_IP)) {
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    $pin = $ip;

                    break;
                }
            }
        }

        return ['host' => $host, 'port' => $port, 'ip' => $pin];
    }

    /**
     * 解析域名对应的 IP（同时尝试 IPv4 与 IPv6）。
     *
     * @return array<int, string>
     */
    private function resolveIps(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $ips = [];

        $ipv4 = gethostbynamel($host);

        if (is_array($ipv4)) {
            $ips = $ipv4;
        }

        if (function_exists('dns_get_record') && defined('DNS_AAAA')) {
            $records = @dns_get_record($host, DNS_AAAA);

            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        $ips = array_values(array_unique(array_filter($ips)));

        if ($ips === []) {
            throw new InvalidArgumentException('无法解析域名 '.$host.'，请确认地址是否正确。');
        }

        return $ips;
    }

    /**
     * 是否公网地址（内网、回环、链路本地、保留段一律拒绝）。
     */
    private function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // 100.64.0.0/10（运营商级 NAT）与 0.0.0.0/8 也不允许
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);

            if ($long === false) {
                return false;
            }

            foreach ([['100.64.0.0', '100.127.255.255'], ['0.0.0.0', '0.255.255.255'], ['192.0.0.0', '192.0.0.255']] as [$from, $to]) {
                if ($long >= ip2long($from) && $long <= ip2long($to)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * 读取响应正文，最多 maxBytes 字节。
     *
     * @return array{0: string, 1: bool, 2: int}
     */
    private function readBody(mixed $stream, int $maxBytes): array
    {
        if (! is_object($stream) || ! method_exists($stream, 'read')) {
            return ['', false, 0];
        }

        $body = '';
        $size = 0;
        $guard = 0;

        while (! $stream->eof() && $size < $maxBytes && $guard < 100000) {
            $guard++;
            $chunk = $stream->read(min(64 * 1024, $maxBytes - $size));

            if ($chunk === '') {
                // 流暂时没有数据时避免死循环
                if ($stream->eof()) {
                    break;
                }

                continue;
            }

            $body .= $chunk;
            $size += strlen($chunk);
        }

        $truncated = false;

        if ($size >= $maxBytes && ! $stream->eof()) {
            $truncated = true;
        }

        $this->closeStreamValue($stream);

        return [$body, $truncated, $size];
    }

    /**
     * 识别响应类型。
     *
     * @return array{0: string, 1: string}
     */
    private function detectKind(string $contentType): array
    {
        $type = strtolower(trim(explode(';', $contentType)[0] ?? ''));

        return match (true) {
            $type === '' => ['text', '未声明类型的文本'],
            str_contains($type, 'html') => ['html', 'HTML 文档'],
            str_contains($type, 'json') => ['json', 'JSON 数据'],
            str_contains($type, 'xml') => ['xml', 'XML / RSS 文档'],
            str_contains($type, 'javascript') => ['javascript', 'JavaScript 脚本'],
            str_contains($type, 'css') => ['css', 'CSS 样式表'],
            str_starts_with($type, 'text/') => ['text', '纯文本'],
            default => ['binary', '二进制内容（'.$type.'）'],
        };
    }

    /**
     * 识别字符集：优先响应头，其次 HTML 内的 meta。
     */
    private function detectCharset(string $contentType, string $body): string
    {
        if (preg_match('/charset\s*=\s*"?([\w-]+)"?/i', $contentType, $matches)) {
            return strtolower($matches[1]);
        }

        $head = substr($body, 0, 4096);

        if (preg_match('/<meta[^>]+charset\s*=\s*["\']?([\w-]+)/i', $head, $matches)) {
            return strtolower($matches[1]);
        }

        if (preg_match('/encoding\s*=\s*["\']([\w-]+)["\']/i', $head, $matches)) {
            return strtolower($matches[1]);
        }

        return '';
    }

    private function toUtf8(string $body, string $charset): string
    {
        $normalized = match (strtolower($charset)) {
            'gb2312', 'gbk', 'gb18030' => 'GB18030',
            'big5' => 'BIG-5',
            default => $charset,
        };

        try {
            $converted = @mb_convert_encoding($body, 'UTF-8', $normalized);
        } catch (Throwable) {
            return $body;
        }

        return is_string($converted) && $converted !== '' ? $converted : $body;
    }

    private function stripBom(string $body): string
    {
        return str_starts_with($body, "\xEF\xBB\xBF") ? substr($body, 3) : $body;
    }

    private function extractTitle(string $body): ?string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $matches)) {
            $title = trim(html_entity_decode(strip_tags($matches[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

            return $title === '' ? null : mb_substr($title, 0, 200);
        }

        return null;
    }

    /**
     * 源码统计（不依赖 DOM，正则统计足够）。
     *
     * @return array<string, int>
     */
    private function analyze(string $body, string $kind): array
    {
        $stats = [
            'bytes' => strlen($body),
            'lines' => substr_count($body, "\n") + 1,
            'characters' => mb_strlen($body),
        ];

        if ($kind === 'html' || $kind === 'xml') {
            $stats['tags'] = preg_match_all('/<[a-z][^>]*>/i', $body);
            $stats['links'] = preg_match_all('/<a\s[^>]*href=/i', $body);
            $stats['scripts'] = preg_match_all('/<script\b/i', $body);
            $stats['images'] = preg_match_all('/<img\b/i', $body);
            $stats['inline_styles'] = preg_match_all('/\sstyle=/i', $body);
        }

        return $stats;
    }

    /**
     * @param  array<string, array<int, string>>  $headers
     * @return array<int, array{name: string, value: string}>
     */
    private function responseHeaderPairs(array $headers): array
    {
        $pairs = [];

        foreach ($headers as $name => $values) {
            foreach ($values as $value) {
                $pairs[] = ['name' => $name, 'value' => mb_substr($value, 0, 500)];
            }
        }

        return $pairs;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<int, array{name: string, value: string}>
     */
    private function headerPairs(array $headers): array
    {
        $pairs = [];

        foreach ($headers as $name => $value) {
            $pairs[] = ['name' => $name, 'value' => mb_substr((string) $value, 0, 500)];
        }

        return $pairs;
    }

    private function absoluteUrl(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($base) ?: [];
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $scheme.'://'.$host.$port.$location;
        }

        $path = $parts['path'] ?? '/';
        $directory = substr($path, 0, (int) strrpos($path, '/') + 1);

        return $scheme.'://'.$host.$port.$directory.$location;
    }

    private function closeStream(Response $response): void
    {
        $this->closeStreamValue($response->toPsrResponse()->getBody());
    }

    private function closeStreamValue(mixed $stream): void
    {
        if (is_object($stream) && method_exists($stream, 'close')) {
            try {
                $stream->close();
            } catch (Throwable) {
                // 关闭失败不影响结果
            }
        }
    }

    private function describeConnectionError(ConnectionException $exception, string $url): string
    {
        $message = $exception->getMessage();

        foreach (['timed out', 'timeout', 'Connection refused', 'Could not resolve host', 'getaddrinfo', 'Failed to open stream', 'SSL', 'certificate'] as $keyword) {
            if (str_contains($message, $keyword)) {
                return match ($keyword) {
                    'timed out', 'timeout' => '请求超时，目标站点响应过慢或不可达。',
                    'Connection refused' => '目标站点拒绝连接（可能是端口未开放或限制了访问）。',
                    'Could not resolve host', 'getaddrinfo' => '无法解析域名，请检查地址是否正确。',
                    'Failed to open stream' => '连接失败：目标站点无响应，或当前服务器到该站点的网络被限制，可稍后重试。',
                    default => 'HTTPS 证书校验失败或握手异常，无法建立连接。',
                };
            }
        }

        return '无法访问该地址：'.mb_substr($message, 0, 160);
    }
}
