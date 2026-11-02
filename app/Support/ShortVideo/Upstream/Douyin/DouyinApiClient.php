<?php

namespace App\Support\ShortVideo\Upstream\Douyin;

/**
 * 抖音 Web 版 detail 接口客户端。
 *
 * 分享页（iesdouyin.com/share/...）已不再输出 SSR 数据，只能改走 Web 接口：
 * 该接口要求携带 a_bogus 签名与 ttwid 游客票据，签名见 ABogus。
 */
final class DouyinApiClient
{
    private const DETAIL_PATH = '/aweme/v1/web/aweme/detail/';

    private const TTWID_URL = 'https://ttwid.bytedance.com/ttwid/union/register/';

    /**
     * 必须与 ABogus 的 UA 特征码一致，否则签名会被判为不合法。
     */
    private const USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

    private static ?string $ttwidCache = null;

    /**
     * 最近一次请求的诊断信息（HTTP 码与响应片段），便于后台排查解析失败原因。
     *
     * @var array{url?: string, code?: int, body?: string}
     */
    private array $debug = [];

    public function __construct(
        private readonly string $cookie = '',
        private readonly int $timeout = 10,
        private readonly string $host = 'www.douyin.com',
    ) {}

    /**
     * @return array{url?: string, code?: int, body?: string}
     */
    public function debug(): array
    {
        return $this->debug;
    }

    /**
     * 取作品详情；失败返回 null，由调用方决定是否继续尝试其它通道。
     *
     * @return array<string, mixed>|null
     */
    public function detail(string $awemeId): ?array
    {
        $msToken = $this->cookieValue('msToken') ?? $this->msToken();
        $params = $this->params($awemeId, $msToken);
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        $sign = (new ABogus)->sign($query);

        $url = 'https://'.$this->host.self::DETAIL_PATH.'?'.$query.'&a_bogus='.rawurlencode($sign);

        $body = $this->request(
            $url,
            [
                'Accept: application/json, text/plain, */*',
                'Referer: https://'.$this->host.'/',
                'User-Agent: '.self::USER_AGENT,
                'Cookie: '.$this->cookieString($params['msToken']),
            ],
        );

        if ($body === null) {
            return null;
        }

        $json = json_decode($body, true);

        if (! is_array($json) || (int) ($json['status_code'] ?? -1) !== 0) {
            return null;
        }

        $detail = $json['aweme_detail'] ?? null;

        return is_array($detail) && $detail !== [] ? $detail : null;
    }

    /**
     * @return array<string, string>
     */
    private function params(string $awemeId, string $msToken): array
    {
        return [
            'device_platform' => 'webapp',
            'aid' => '6383',
            'channel' => 'channel_pc_web',
            'aweme_id' => $awemeId,
            'pc_client_type' => '1',
            'version_code' => '190500',
            'version_name' => '19.5.0',
            'cookie_enabled' => 'true',
            'screen_width' => '1920',
            'screen_height' => '1080',
            'browser_language' => 'zh-CN',
            'browser_platform' => 'Win32',
            'browser_name' => 'Chrome',
            'browser_version' => '120.0.0.0',
            'browser_online' => 'true',
            'engine_name' => 'Blink',
            'engine_version' => '120.0.0.0',
            'os_name' => 'Windows',
            'os_version' => '10',
            'cpu_core_num' => '12',
            'device_memory' => '8',
            'platform' => 'PC',
            'downlink' => '10',
            'effective_type' => '4g',
            'round_trip_time' => '50',
            'webid' => $this->webId(),
            'msToken' => $msToken,
        ];
    }

    /**
     * 从配置的 Cookie 里取某个字段，取不到返回 null。
     */
    private function cookieValue(string $name): ?string
    {
        if (preg_match('/(?:^|;\s*)'.preg_quote($name, '/').'=([^;]*)/', $this->cookie, $matched) === 1) {
            return $matched[1] !== '' ? $matched[1] : null;
        }

        return null;
    }

    private function cookieString(string $msToken): string
    {
        $parts = [];

        if (trim($this->cookie) !== '') {
            $parts[] = trim($this->cookie, "; \t\n\r\0\x0B");
        }

        // 配置的 Cookie 里已有 ttwid / msToken 时以配置为准，避免同名重复导致风控判定异常
        if ($this->cookieValue('ttwid') === null) {
            $ttwid = $this->ttwid();

            if ($ttwid !== '') {
                $parts[] = 'ttwid='.$ttwid;
            }
        }

        if ($this->cookieValue('msToken') === null) {
            $parts[] = 'msToken='.$msToken;
        }

        return implode('; ', $parts);
    }

    /**
     * 游客 ttwid：向字节的 union register 接口注册一次，进程内复用。
     */
    private function ttwid(): string
    {
        if (self::$ttwidCache !== null) {
            return self::$ttwidCache;
        }

        $ch = curl_init(self::TTWID_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HEADER => true,
            CURLOPT_USERAGENT => self::USER_AGENT,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'region' => 'cn',
                'aid' => 1768,
                'needFid' => false,
                'service' => 'www.ixigua.com',
                'migrate_info' => ['ticket' => '', 'source' => 'node'],
                'cbUrlProtocol' => 'https',
                'union' => true,
            ]),
        ]);

        $response = (string) curl_exec($ch);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headers = substr($response, 0, $headerSize);

        self::$ttwidCache = preg_match('/ttwid=([^;]+)/', $headers, $matched) === 1 ? trim($matched[1]) : '';

        return self::$ttwidCache;
    }

    private function webId(): string
    {
        $digits = '';

        for ($i = 0; $i < 19; $i++) {
            $digits .= (string) mt_rand(0, 9);
        }

        return ltrim($digits, '0') ?: '7'.$digits;
    }

    /**
     * msToken：接口只作为反爬指纹的一部分，随机生成即可通过校验。
     */
    private function msToken(): string
    {
        $charset = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789=';
        $length = strlen($charset) - 1;
        $token = '';

        for ($i = 0; $i < 172; $i++) {
            $token .= $charset[mt_rand(0, $length)];
        }

        return $token;
    }

    /**
     * @param  list<string>  $headers
     */
    private function request(string $url, array $headers): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_ENCODING => 'gzip,deflate',
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        $this->debug = [
            'url' => $url,
            'code' => $code,
            'body' => mb_substr((string) $body, 0, 400),
        ];

        if ($body === false || $code !== 200) {
            return null;
        }

        return (string) $body;
    }
}
