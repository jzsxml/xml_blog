<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * 出站 HTTP：不自动跟随重定向，每一跳都做公网校验并钉住 DNS。
 *
 * 供短视频 / 音乐试听代理、图集打包等使用；额外策略（如 CDN 后缀白名单）由调用方传入。
 */
final class PinnedHttpClient
{
    public function __construct(private readonly PublicUrlGuard $guard)
    {
    }

    public static function openInternet(): self
    {
        return new self(new PublicUrlGuard([]));
    }

    /**
     * 探测最终响应头（正文最多读取 $maxBodyBytes 字节）。
     *
     * @param  callable(string): bool|null  $allowUrl
     * @return array{status: int, type: string, length: ?string, range: ?string, url: string}|null
     */
    public function probe(
        string $url,
        array $requestHeaders,
        int $connectTimeout = 10,
        int $timeout = 20,
        int $maxRedirects = 5,
        ?callable $allowUrl = null,
        int $maxBodyBytes = 2048,
    ): ?array {
        try {
            $final = $this->resolveFinalUrl($url, $requestHeaders, $connectTimeout, $timeout, $maxRedirects, $allowUrl);
        } catch (InvalidArgumentException) {
            return null;
        }

        $guard = $this->guard->assert($final);
        $headers = ['content-type' => '', 'content-length' => null, 'content-range' => null];
        $status = 0;
        $received = 0;

        $ch = curl_init($final);
        curl_setopt_array($ch, $this->baseOptions($requestHeaders, $connectTimeout, $timeout, $guard, [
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

                if (in_array($name, ['content-type', 'content-length', 'content-range'], true)) {
                    $headers[$name] = $value;
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$received, $maxBodyBytes): int {
                $received += strlen($chunk);

                return $received > $maxBodyBytes ? -1 : strlen($chunk);
            },
        ]));

        curl_exec($ch);

        if ($status === 0) {
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }

        curl_close($ch);

        if ($status < 200 || $status >= 400) {
            return null;
        }

        return [
            'status' => $status,
            'type' => (string) ($headers['content-type'] ?? ''),
            'length' => isset($headers['content-length']) ? (string) $headers['content-length'] : null,
            'range' => isset($headers['content-range']) ? (string) $headers['content-range'] : null,
            'url' => $final,
        ];
    }

    /**
     * 流式转发正文（$finalUrl 为已解析重定向后的地址）。
     *
     * @param  callable(string): bool|null  $allowUrl
     */
    public function stream(
        string $url,
        array $requestHeaders,
        int $connectTimeout,
        int $timeout,
        int $maxRedirects,
        ?callable $allowUrl,
        callable $writeChunk,
        int $lowSpeedLimit = 1024,
        int $lowSpeedTime = 30,
    ): void {
        $final = $this->resolveFinalUrl($url, $requestHeaders, $connectTimeout, min($timeout, 30), $maxRedirects, $allowUrl);
        $guard = $this->guard->assert($final);

        $ch = curl_init($final);
        curl_setopt_array($ch, $this->baseOptions($requestHeaders, $connectTimeout, $timeout, $guard, [
            CURLOPT_LOW_SPEED_LIMIT => $lowSpeedLimit,
            CURLOPT_LOW_SPEED_TIME => $lowSpeedTime,
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use ($writeChunk): int {
                return $writeChunk($chunk);
            },
        ]));

        curl_exec($ch);
        curl_close($ch);
    }

    /**
     * 流式转发（$url 须已是 resolveFinalUrl / probe 得到的最终地址，避免重复跟跳）。
     *
     * @param  callable(string): bool|null  $allowUrl
     */
    public function streamResolved(
        string $url,
        array $requestHeaders,
        int $connectTimeout,
        int $timeout,
        ?callable $allowUrl,
        callable $writeChunk,
        int $lowSpeedLimit = 1024,
        int $lowSpeedTime = 30,
    ): void {
        $url = trim($url);

        if ($url === '') {
            throw new InvalidArgumentException('地址为空。');
        }

        $this->assertAllowed($url, $allowUrl);
        $guard = $this->guard->assert($url);

        $ch = curl_init($url);
        curl_setopt_array($ch, $this->baseOptions($requestHeaders, $connectTimeout, $timeout, $guard, [
            CURLOPT_LOW_SPEED_LIMIT => $lowSpeedLimit,
            CURLOPT_LOW_SPEED_TIME => $lowSpeedTime,
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use ($writeChunk): int {
                return $writeChunk($chunk);
            },
        ]));

        curl_exec($ch);
        curl_close($ch);
    }

    /**
     * 抓取有限字节（不跟随自动重定向之外的额外逻辑）。
     *
     * @param  callable(string): bool|null  $allowUrl
     */
    public function fetchBody(
        string $url,
        array $requestHeaders,
        int $limit,
        int $connectTimeout = 8,
        int $timeout = 30,
        int $maxRedirects = 5,
        ?callable $allowUrl = null,
    ): ?string {
        try {
            $final = $this->resolveFinalUrl($url, $requestHeaders, $connectTimeout, $timeout, $maxRedirects, $allowUrl);
        } catch (InvalidArgumentException) {
            return null;
        }

        $guard = $this->guard->assert($final);
        $buffer = '';
        $status = 0;

        $ch = curl_init($final);
        curl_setopt_array($ch, $this->baseOptions($requestHeaders, $connectTimeout, $timeout, $guard, [
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$status): int {
                $trim = trim($line);

                if (stripos($trim, 'HTTP/') === 0) {
                    $status = (int) (explode(' ', $trim)[1] ?? 0);
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$buffer, $limit): int {
                if (strlen($buffer) + strlen($chunk) > $limit) {
                    return -1;
                }

                $buffer .= $chunk;

                return strlen($chunk);
            },
        ]));

        curl_exec($ch);

        if ($status === 0) {
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }

        curl_close($ch);

        if ($status < 200 || $status >= 300 || $buffer === '') {
            return null;
        }

        return $buffer;
    }

    /**
     * 单次 HTTP 请求（不跟随重定向），返回状态、响应头与有限正文。
     *
     * @param  array<int, string>  $requestHeaders  CURLOPT_HTTPHEADER 格式（"Name: value"）
     * @param  callable(array<string, array<int, string>>): void|null  $onHeaders  响应头接收完毕时回调
     * @return array{
     *     status: int,
     *     headers: array<string, array<int, string>>,
     *     body: string,
     *     truncated: bool,
     *     location: string,
     * }
     */
    public function requestOnce(
        string $url,
        string $method,
        array $requestHeaders,
        int $connectTimeout,
        int $timeout,
        int $maxBytes,
        ?callable $onHeaders = null,
    ): array {
        if (! function_exists('curl_init')) {
            throw new InvalidArgumentException('服务器未启用 PHP cURL 扩展，无法执行出站请求。');
        }

        $guard = $this->guard->assert($url);
        $status = 0;
        $responseHeaders = [];
        $body = '';
        $truncated = false;
        $location = '';
        $headersComplete = false;
        $headerError = null;

        $extra = [
            CURLOPT_ENCODING => '',
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (
                &$status,
                &$responseHeaders,
                &$location,
                &$headersComplete,
                &$headerError,
                $onHeaders,
            ): int {
                $trim = trim($line);

                if ($headersComplete) {
                    return strlen($line);
                }

                if ($trim === '') {
                    if ($status > 0) {
                        $headersComplete = true;

                        if ($onHeaders !== null) {
                            try {
                                $onHeaders($responseHeaders);
                            } catch (InvalidArgumentException $exception) {
                                $headerError = $exception;
                            }
                        }
                    }

                    return strlen($line);
                }

                if (stripos($trim, 'HTTP/') === 0) {
                    $status = (int) (explode(' ', $trim)[1] ?? 0);
                    $responseHeaders = [];

                    return strlen($line);
                }

                if (! str_contains($trim, ':')) {
                    return strlen($line);
                }

                [$name, $value] = explode(':', $trim, 2);
                $name = trim($name);
                $value = trim($value);
                $responseHeaders[$name][] = $value;

                if (strcasecmp($name, 'Location') === 0) {
                    $location = $value;
                }

                return strlen($line);
            },
        ];

        $method = strtoupper($method);

        if ($method === 'HEAD') {
            $extra[CURLOPT_NOBODY] = true;
        } else {
            $extra[CURLOPT_WRITEFUNCTION] = function ($ch, string $chunk) use (
                &$body,
                $maxBytes,
                &$truncated,
                &$headerError,
            ): int {
                if ($headerError instanceof InvalidArgumentException) {
                    return -1;
                }

                $remaining = $maxBytes - strlen($body);

                if ($remaining <= 0) {
                    $truncated = true;

                    return -1;
                }

                if (strlen($chunk) > $remaining) {
                    $body .= substr($chunk, 0, $remaining);
                    $truncated = true;

                    return -1;
                }

                $body .= $chunk;

                return strlen($chunk);
            };
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, $this->baseOptions($requestHeaders, $connectTimeout, $timeout, $guard, $extra));

        curl_exec($ch);

        if ($status === 0) {
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }

        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        if ($headerError instanceof InvalidArgumentException) {
            throw $headerError;
        }

        if ($errno !== 0 && $status === 0 && $body === '') {
            throw new InvalidArgumentException($this->describeCurlFailure($errno, $error));
        }

        return [
            'status' => $status,
            'headers' => $responseHeaders,
            'body' => $body,
            'truncated' => $truncated,
            'location' => $location,
        ];
    }

    protected function describeCurlFailure(int $errno, string $error): string
    {
        $message = $error !== '' ? $error : '未知网络错误';

        return match (true) {
            $errno === CURLE_OPERATION_TIMEDOUT => '请求超时，目标站点响应过慢或不可达。',
            $errno === CURLE_COULDNT_CONNECT => '目标站点拒绝连接（可能是端口未开放或限制了访问）。',
            $errno === CURLE_COULDNT_RESOLVE_HOST => '无法解析域名，请检查地址是否正确。',
            str_contains(strtolower($message), 'ssl') || str_contains(strtolower($message), 'certificate') => 'HTTPS 证书校验失败或握手异常，无法建立连接。',
            default => '无法访问该地址：'.mb_substr($message, 0, 160),
        };
    }

    /**
     * @param  callable(string): bool|null  $allowUrl
     */
    protected function resolveFinalUrl(
        string $url,
        array $requestHeaders,
        int $connectTimeout,
        int $timeout,
        int $maxRedirects,
        ?callable $allowUrl,
    ): string {
        $current = trim($url);

        if ($current === '') {
            throw new InvalidArgumentException('地址为空。');
        }

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $this->assertAllowed($current, $allowUrl);
            $this->guard->assert($current);

            [$status, $location] = $this->requestHeadersOnly($current, $requestHeaders, $connectTimeout, $timeout);

            if ($status >= 300 && $status < 400 && $location !== '') {
                $current = $this->guard->absolute($current, $location);

                continue;
            }

            if ($status >= 200 && $status < 400) {
                return $current;
            }

            throw new InvalidArgumentException('目标地址不可达（HTTP '.$status.'）。');
        }

        throw new InvalidArgumentException('重定向次数过多。');
    }

    protected function requestHeadersOnly(string $url, array $requestHeaders, int $connectTimeout, int $timeout): array
    {
        $guard = $this->guard->assert($url);
        $status = 0;
        $location = '';

        $ch = curl_init($url);
        curl_setopt_array($ch, $this->baseOptions($requestHeaders, $connectTimeout, $timeout, $guard, [
            CURLOPT_NOBODY => true,
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$status, &$location): int {
                $trim = trim($line);

                if (stripos($trim, 'HTTP/') === 0) {
                    $status = (int) (explode(' ', $trim)[1] ?? 0);

                    return strlen($line);
                }

                if (strtolower(substr($trim, 0, 9)) === 'location:') {
                    $location = trim(substr($trim, 9));
                }

                return strlen($line);
            },
        ]));

        curl_exec($ch);

        if ($status === 0) {
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }

        $error = curl_error($ch);
        curl_close($ch);

        // 部分 CDN 不接受 HEAD，退回 GET 但只读响应头
        if ($status === 405 || ($status === 0 && $error !== '')) {
            return $this->requestHeadersViaGet($url, $requestHeaders, $connectTimeout, $timeout);
        }

        return [$status, $location];
    }

    protected function requestHeadersViaGet(string $url, array $requestHeaders, int $connectTimeout, int $timeout): array
    {
        $guard = $this->guard->assert($url);
        $status = 0;
        $location = '';
        $received = 0;

        $ch = curl_init($url);
        curl_setopt_array($ch, $this->baseOptions($requestHeaders, $connectTimeout, $timeout, $guard, [
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$status, &$location): int {
                $trim = trim($line);

                if (stripos($trim, 'HTTP/') === 0) {
                    $status = (int) (explode(' ', $trim)[1] ?? 0);

                    return strlen($line);
                }

                if (strtolower(substr($trim, 0, 9)) === 'location:') {
                    $location = trim(substr($trim, 9));
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function ($ch, string $chunk) use (&$received): int {
                $received += strlen($chunk);

                return $received > 2048 ? -1 : strlen($chunk);
            },
        ]));

        curl_exec($ch);

        if ($status === 0) {
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        }

        curl_close($ch);

        return [$status, $location];
    }

    /**
     * @param  array<string, mixed>  $extra
     * @param  array{host: string, port: int, ip: ?string, resolve: array<int, string>}  $guard
     * @return array<string, mixed>
     */
    protected function baseOptions(array $requestHeaders, int $connectTimeout, int $timeout, array $guard, array $extra = []): array
    {
        // 必须用 + 合并：array_merge 会把 CURLOPT_* 的数字键重排成 0、1、2…，PHP 8+ 会报无效选项。
        $options = [
            CURLOPT_HTTPHEADER => $requestHeaders,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ] + $extra;

        if ($guard['resolve'] !== [] && defined('CURLOPT_RESOLVE')) {
            $options[CURLOPT_RESOLVE] = $guard['resolve'];
        }

        return $options;
    }

    protected function assertAllowed(string $url, ?callable $allowUrl): void
    {
        if ($allowUrl !== null && ! $allowUrl($url)) {
            throw new InvalidArgumentException('地址不在允许范围内。');
        }
    }
}
