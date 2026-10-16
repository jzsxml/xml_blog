<?php

namespace App\Services;

use InvalidArgumentException;
use Ip2Region;
use Throwable;

/**
 * IP 地址查询：归属地（离线 ip2region 库）、地址类型判断与格式 / 网段换算。
 */
class IpLookupService
{
    /**
     * IPv4 特殊网段。
     */
    private const IPV4_RANGES = [
        ['0.0.0.0/8', '本网络（保留）'],
        ['10.0.0.0/8', '私网地址（RFC1918）'],
        ['100.64.0.0/10', '运营商级 NAT（CGNAT）'],
        ['127.0.0.0/8', '回环地址'],
        ['169.254.0.0/16', '链路本地地址（APIPA）'],
        ['172.16.0.0/12', '私网地址（RFC1918）'],
        ['192.0.0.0/24', 'IETF 协议保留'],
        ['192.0.2.0/24', '文档示例地址'],
        ['192.168.0.0/16', '私网地址（RFC1918）'],
        ['198.18.0.0/15', '网络基准测试地址'],
        ['198.51.100.0/24', '文档示例地址'],
        ['203.0.113.0/24', '文档示例地址'],
        ['224.0.0.0/4', '组播地址'],
        ['240.0.0.0/4', '保留地址'],
    ];

    /**
     * IPv6 特殊网段。
     */
    private const IPV6_RANGES = [
        ['::/128', '未指定地址'],
        ['::1/128', '回环地址'],
        ['64:ff9b::/96', 'NAT64 转换地址'],
        ['fc00::/7', '唯一本地地址（ULA）'],
        ['fe80::/10', '链路本地地址'],
        ['ff00::/8', '组播地址'],
        ['2001:db8::/32', '文档示例地址'],
        ['2002::/16', '6to4 隧道地址'],
    ];

    private ?Ip2Region $searcher = null;

    /**
     * @return array<string, mixed>
     */
    public function lookup(string $ip): array
    {
        $raw = trim($ip);

        if ($raw === '') {
            throw new InvalidArgumentException('请输入需要查询的 IP 地址。');
        }

        $prefix = null;

        if (str_contains($raw, '/')) {
            [$raw, $prefixPart] = explode('/', $raw, 2);
            $prefix = $prefixPart === '' ? null : (int) $prefixPart;
        }

        if (filter_var($raw, FILTER_VALIDATE_IP) === false) {
            throw new InvalidArgumentException('IP 地址格式不正确。');
        }

        $isV6 = (bool) filter_var($raw, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
        $scope = $this->scopeOf($raw, $isV6);
        $location = $isV6 ? null : $this->lookupLocation($raw);

        return [
            'ip' => $raw,
            'version' => $isV6 ? 'IPv6' : 'IPv4',
            'scope' => $scope['label'],
            'is_public' => $scope['is_public'],
            'location' => $location,
            'format' => $this->formatOf($raw, $isV6),
            'network' => $isV6 ? null : $this->networkOf($raw, $prefix),
            'notice' => $isV6
                ? '离线库未安装 IPv6 数据文件（约 36MB），暂时只能返回地址类型与格式转换结果。'
                : ($location === null ? '该地址无归属地记录（通常是保留地址）。' : null),
        ];
    }

    /**
     * 归属地简表（访客记录等高频场景）：只取国家 / 省 / 市 / 运营商与地址类型，
     * 不做格式换算与网段计算；私网、回环等地址直接返回地址类型，不查离线库。
     *
     * @return array{country: string|null, province: string|null, city: string|null, isp: string|null, scope: string, is_public: bool}
     */
    public function locate(string $ip): array
    {
        $raw = trim($ip);

        if ($raw === '' || filter_var($raw, FILTER_VALIDATE_IP) === false) {
            return [
                'country' => null,
                'province' => null,
                'city' => null,
                'isp' => null,
                'scope' => '未知地址',
                'is_public' => false,
            ];
        }

        $isV6 = (bool) filter_var($raw, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6);
        $scope = $this->scopeOf($raw, $isV6);
        $location = (! $isV6 && $scope['is_public']) ? $this->lookupLocation($raw) : null;

        return [
            'country' => $location['country'] ?? null,
            'province' => $location['province'] ?? null,
            'city' => $location['city'] ?? null,
            'isp' => $location['isp'] ?? null,
            'scope' => $scope['label'],
            'is_public' => $scope['is_public'],
        ];
    }

    /**
     * 归属地概要，供「按属地自动查询」这类场景使用（例如天气工具首屏定位）：
     *  - country：离线库给出的国家 / 地区，查不到为 null（本机、内网、保留地址等）；
     *  - domestic：是否为中国（离线库里港澳台的国家字段同样是「中国」）；
     *  - foreign：是否明确判定为境外（有国家且不是中国）；
     *  - place：国内地址的市级名称，只有省级字段时（直辖市、港澳台）退一级用省级名称；
     *    境外地址与查不到归属地时为 null。
     *
     * @return array{country: string|null, domestic: bool, foreign: bool, place: string|null}
     */
    public function origin(string $ip): array
    {
        $location = $this->locate($ip);
        $country = $location['is_public'] ? $location['country'] : null;
        $domestic = $country === '中国';

        return [
            'country' => $country,
            'domestic' => $domestic,
            'foreign' => $country !== null && ! $domestic,
            'place' => $domestic ? ($location['city'] ?? $location['province']) : null,
        ];
    }

    /**
     * 归属地查询（仅 IPv4）。
     *
     * @return array<string, string|null>|null
     */
    protected function lookupLocation(string $ip): ?array
    {
        try {
            $raw = $this->searcher()->search($ip);
        } catch (Throwable) {
            return null;
        }

        if (! is_string($raw) || $raw === '') {
            return null;
        }

        [$country, $province, $city, $isp, $code] = array_pad(explode('|', $raw), 5, '0');

        if ($country === 'Reserved') {
            return null;
        }

        $clean = fn (?string $value): ?string => ($value === null || $value === '' || $value === '0') ? null : $value;

        $country = $clean($country);
        $province = $clean($province);
        $city = $clean($city);
        $isp = $clean($isp);

        $parts = array_filter([$country, $province, $city]);
        $text = $parts === [] ? null : implode(' ', $parts);

        if ($text !== null && $isp !== null) {
            $text .= " · {$isp}";
        }

        return [
            'country' => $country,
            'province' => $province,
            'city' => $city,
            'isp' => $isp,
            'country_code' => $clean($code),
            'text' => $text,
        ];
    }

    /**
     * 地址类型：公网 / 私网 / 回环等。
     *
     * @return array{label: string, is_public: bool}
     */
    protected function scopeOf(string $ip, bool $isV6): array
    {
        foreach ($isV6 ? self::IPV6_RANGES : self::IPV4_RANGES as [$cidr, $label]) {
            if ($this->inRange($ip, $cidr)) {
                return ['label' => $label, 'is_public' => false];
            }
        }

        return ['label' => '公网地址', 'is_public' => true];
    }

    /**
     * 格式换算：IPv4 十进制 / 十六进制 / 二进制，IPv6 压缩与展开形式。
     *
     * @return array<string, string>
     */
    protected function formatOf(string $ip, bool $isV6): array
    {
        $bytes = (string) inet_pton($ip);
        $hex = bin2hex($bytes);

        if ($isV6) {
            return [
                '压缩形式' => (string) inet_ntop($bytes),
                '展开形式' => implode(':', str_split($hex, 4)),
                '十六进制（无分隔）' => $hex,
            ];
        }

        $long = (int) ip2long($ip);

        return [
            '十进制' => (string) $long,
            '十六进制' => '0x'.strtoupper(dechex($long)),
            '二进制' => implode('.', str_split(str_pad(decbin($long), 32, '0', STR_PAD_LEFT), 8)),
        ];
    }

    /**
     * 网段计算（IPv4，需输入 IP/前缀）。
     *
     * @return array<string, mixed>|null
     */
    protected function networkOf(string $ip, ?int $prefix): ?array
    {
        if ($prefix === null) {
            return null;
        }

        if ($prefix < 0 || $prefix > 32) {
            throw new InvalidArgumentException('前缀长度应在 0 - 32 之间。');
        }

        $bytes = (string) inet_pton($ip);
        $hostBits = 32 - $prefix;

        // /31 的两个地址都可通信（RFC3021），/32 只有一个地址
        $hosts = match (true) {
            $prefix === 32 => 1,
            $prefix === 31 => 2,
            default => max(0, (2 ** $hostBits) - 2),
        };

        $network = $this->maskBytes($bytes, $prefix, false);
        $broadcast = $this->maskBytes($bytes, $prefix, true);

        return [
            'prefix' => $prefix,
            'mask' => $prefix === 0 ? '0.0.0.0' : long2ip((~0 << $hostBits) & 0xFFFFFFFF),
            'network' => inet_ntop($network),
            'broadcast' => inet_ntop($broadcast),
            'hosts' => number_format($hosts, 0, '.', ''),
            'range' => inet_ntop($network).' - '.inet_ntop($broadcast),
        ];
    }

    /**
     * 按前缀长度处理字节串：
     * $broadcast = false 时主机位置 0（网络地址），true 时主机位置 1（广播地址）。
     */
    protected function maskBytes(string $bytes, int $prefix, bool $broadcast): string
    {
        $result = '';
        $length = strlen($bytes);

        for ($index = 0; $index < $length; $index++) {
            $networkBits = min(8, max(0, $prefix - $index * 8));
            $hostBits = 8 - $networkBits;
            $value = ord($bytes[$index]);

            if ($networkBits === 0) {
                $result .= chr($broadcast ? 0xFF : 0x00);

                continue;
            }

            if ($networkBits === 8) {
                $result .= chr($value);

                continue;
            }

            // 高 networkBits 位保留，低 hostBits 位按需置 0 / 置 1
            $networkMask = (0xFF << $hostBits) & 0xFF;
            $hostMask = 0xFF >> $networkBits;

            $result .= chr($broadcast
                ? (($value & $networkMask) | $hostMask)
                : ($value & $networkMask));
        }

        return $result;
    }

    /**
     * 判断 IP 是否属于某个 CIDR 网段（同时支持 IPv4 / IPv6）。
     */
    public function inRange(string $ip, string $cidr): bool
    {
        [$network, $prefixPart] = array_pad(explode('/', $cidr, 2), 2, null);

        if ($prefixPart === null) {
            return false;
        }

        $ipBytes = @inet_pton($ip);
        $netBytes = @inet_pton($network);

        if ($ipBytes === false || $netBytes === false || strlen($ipBytes) !== strlen($netBytes)) {
            return false;
        }

        $prefix = (int) $prefixPart;
        $fullBytes = intdiv($prefix, 8);
        $remaining = $prefix % 8;

        if ($fullBytes > 0 && substr($ipBytes, 0, $fullBytes) !== substr($netBytes, 0, $fullBytes)) {
            return false;
        }

        if ($remaining === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $remaining)) & 0xFF;

        return (ord($ipBytes[$fullBytes]) & $mask) === (ord($netBytes[$fullBytes]) & $mask);
    }

    protected function searcher(): Ip2Region
    {
        return $this->searcher ??= new Ip2Region;
    }

    /**
     * 离线库信息，用于页面展示数据来源。
     *
     * @return array<string, mixed>
     */
    public function databaseInfo(): array
    {
        try {
            return [
                'ipv4' => $this->searcher()->isIPv4Supported(),
                'ipv6' => $this->searcher()->isIPv6Supported(),
            ];
        } catch (Throwable) {
            return ['ipv4' => false, 'ipv6' => false];
        }
    }
}
