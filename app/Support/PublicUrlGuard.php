<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * 访客指定地址的访问白名单：只放行公网 http / https。
 *
 * 与 WebFetchService 内的校验规则保持一致：协议、端口、DNS 解析出的所有 IP
 * 都必须是公网地址，并把连接钉到已校验的 IP，避免 DNS 重绑定把请求引到内网。
 */
final class PublicUrlGuard
{
    /**
     * @param  array<int, int>  $allowedPorts  允许的端口，空数组表示不限
     */
    public function __construct(private readonly array $allowedPorts = [])
    {
    }

    public static function fromConfig(string $configKey = 'tool_m3u8'): self
    {
        return new self((array) config($configKey.'.allowed_ports', [80, 443]));
    }

    /**
     * 补全协议并去掉首尾空白；超过长度上限直接拒绝。
     */
    public function normalize(string $url): string
    {
        $url = trim($url);

        if ($url === '') {
            throw new InvalidArgumentException('请填写 m3u8 链接。');
        }

        if (! preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $url = 'https://'.ltrim($url, '/');
        }

        if (mb_strlen($url) > 2048) {
            throw new InvalidArgumentException('链接过长（最多 2048 个字符）。');
        }

        return $url;
    }

    /**
     * 校验地址是否可安全出站访问（不抛异常时返回 true）。
     */
    public function allows(string $url): bool
    {
        try {
            $this->assert($url);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * 校验地址并返回可钉住的 host / 端口 / 公网 IP。
     *
     * @return array{host: string, port: int, ip: ?string, resolve: array<int, string>}
     */
    public function assert(string $url): array
    {
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['host'])) {
            throw new InvalidArgumentException('链接格式不正确，请检查后重试。');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('只支持 http 与 https 协议的地址。');
        }

        $host = trim((string) $parts['host'], '[]');
        $port = (int) ($parts['port'] ?? ($scheme === 'https' ? 443 : 80));

        if ($this->allowedPorts !== [] && ! in_array($port, $this->allowedPorts, true)) {
            throw new InvalidArgumentException(sprintf(
                '端口 %d 不在允许范围内（可访问端口：%s）。',
                $port,
                implode('、', $this->allowedPorts),
            ));
        }

        $ips = $this->resolveIps($host);

        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new InvalidArgumentException('出于安全考虑，不能访问内网、回环或保留地址（'.$host.'）。');
            }
        }

        $resolve = [];
        $pin = null;

        if (! filter_var($host, FILTER_VALIDATE_IP)) {
            $pinCandidates = [];

            foreach ($ips as $ip) {
                if ($pin === null) {
                    $pin = $ip;
                }

                // SSRF 校验覆盖全部 A/AAAA；出站钉住只用 IPv4，避免宿主机无 IPv6 时 curl 先连 v6 直接失败。
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
                    $pinCandidates[] = $ip;

                    continue;
                }

                $resolve[] = $this->formatCurlResolveEntry($host, $port, $ip);
            }

            if ($resolve === [] && $pinCandidates !== []) {
                foreach ($pinCandidates as $ip) {
                    $resolve[] = $this->formatCurlResolveEntry($host, $port, $ip);
                }
            }

            if ($resolve === []) {
                throw new InvalidArgumentException('无法钉住域名 '.$host.' 的解析结果。');
            }
        }

        return ['host' => $host, 'port' => $port, 'ip' => $pin, 'resolve' => $resolve];
    }

    /**
     * 将 assert 结果应用到 curl 选项（钉住已校验的解析记录）。
     *
     * @param  array{host: string, port: int, ip: ?string, resolve: array<int, string>}  $guard
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function applyCurlResolve(array $guard, array $options): array
    {
        if ($guard['resolve'] !== [] && defined('CURLOPT_RESOLVE')) {
            $options[CURLOPT_RESOLVE] = $guard['resolve'];
        }

        return $options;
    }

    /**
     * 把相对地址补全为绝对地址。
     */
    public function absolute(string $base, string $location): string
    {
        $location = trim($location);

        if ($location === '') {
            return $base;
        }

        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($base) ?: [];
        $scheme = (string) ($parts['scheme'] ?? 'https');
        $host = (string) ($parts['host'] ?? '');
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        if (str_starts_with($location, '//')) {
            return $scheme.':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $scheme.'://'.$host.$port.$location;
        }

        $path = (string) ($parts['path'] ?? '/');
        $directory = substr($path, 0, (int) strrpos($path, '/') + 1);

        return $scheme.'://'.$host.$port.$directory.$location;
    }

    /**
     * CURLOPT_RESOLVE 条目；IPv6 地址须用方括号，否则会被冒号拆错导致无法连接。
     */
    private function formatCurlResolveEntry(string $host, int $port, string $ip): string
    {
        $address = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? '['.$ip.']'
            : $ip;

        return sprintf('%s:%d:%s', $host, $port, $address);
    }

    /**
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
}
