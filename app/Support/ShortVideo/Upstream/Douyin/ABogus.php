<?php

namespace App\Support\ShortVideo\Upstream\Douyin;

/**
 * 抖音 Web API 的 a_bogus 签名（纯 PHP 实现，无需 Node / exec）。
 *
 * 算法由 SM3 国密哈希 + RC4 + 魔改 base64 组成，作用于「URL 参数 + UA 特征 + 浏览器指纹」，
 * 生成 detail 接口必须携带的 a_bogus 参数。SM3 自带实现，不依赖 OpenSSL 是否编译了国密算法。
 *
 * 算法来源：TikTokDownloader / Douyin_TikTok_Download_API 的 Python 版实现
 * （JoeanAmier、Evil0ctal，均以公开方式发布），此处按相同流程改写为 PHP，
 * 仅用于本站已公开的「分享链接解析」功能，不涉及账号登录态。
 */
final class ABogus
{
    private const END_STRING = 'cus';

    /**
     * UA 特征码，对应桌面版 Chrome 的 User-Agent；发起请求时必须使用同一组 UA。
     */
    private const UA_CODE = [
        76, 98, 15, 131, 97, 245, 224, 133, 122, 199,
        241, 166, 79, 34, 90, 191, 128, 126, 122, 98,
        66, 11, 14, 40, 49, 110, 110, 173, 67, 96, 138, 252,
    ];

    /**
     * 浏览器指纹：屏幕宽高、外框、时区偏移、内核信息等，与 window.screen 取值一致。
     */
    private const BROWSER = '1536|742|1536|864|0|0|0|0|1536|864|1536|864|1536|742|24|24|MacIntel';

    private const CHARSET = 'Dkdpgh2ZmsQB80/MfvV36XI1R45-WUAlEixNLwoqYTOPuzKFjJnry79HbGcaStCe';

    private array $browserCode;

    private int $browserLength;

    public function __construct(?string $browser = null)
    {
        $browser ??= self::BROWSER;

        $this->browserCode = array_values(unpack('C*', $browser));
        $this->browserLength = strlen($browser);
    }

    /**
     * 生成 a_bogus（未做 URL 编码，调用方拼 query 时需要 rawurlencode）。
     *
     * @param  array<string, mixed>|string  $params 参与签名的参数（不含 a_bogus 本身）
     */
    public function sign(array|string $params, string $method = 'GET'): string
    {
        if (is_array($params)) {
            $params = http_build_query($params, '', '&', PHP_QUERY_RFC1738);
        }

        return $this->encode($this->string1().$this->string2($params, $method));
    }

    /* ---------------- 随机数与字符串 1 ---------------- */

    private function randomFloat(): float
    {
        return mt_rand() / mt_getrandmax() * 10000;
    }

    /**
     * @return list<int>
     */
    private function randomList(float $random, int $a, int $b, int $d, int $e, int $f, int $g): array
    {
        $value = (int) $random;
        $low = $value & 255;
        $high = ($value >> 8) & 255;

        return [
            ($low & $a) | $d,
            ($low & $b) | $e,
            ($high & $a) | $f,
            ($high & $b) | $g,
        ];
    }

    private function string1(): string
    {
        $one = $this->randomList($this->randomFloat(), 170, 85, 1, 2, 5, 45 & 170);
        $two = $this->randomList($this->randomFloat(), 170, 85, 1, 0, 0, 0);
        $three = $this->randomList($this->randomFloat(), 170, 85, 1, 0, 5, 0);

        return $this->toBytes(array_merge($one, $two, $three));
    }

    /* ---------------- 字符串 2 ---------------- */

    private function string2(string $params, string $method): string
    {
        $startTime = (int) floor(microtime(true) * 1000);
        $endTime = $startTime + mt_rand(4, 8);

        $paramsCode = $this->paramsCode($params);
        $methodCode = $this->methodCode($method);

        $a = ($endTime >> 24) & 255;
        $b = $paramsCode[21];
        $c = self::UA_CODE[23];
        $d = ($endTime >> 16) & 255;
        $e = $paramsCode[22];
        $f = self::UA_CODE[24];
        $g = ($endTime >> 8) & 255;
        $h = $endTime & 255;
        $i = ($startTime >> 24) & 255;
        $j = ($startTime >> 16) & 255;
        $k = ($startTime >> 8) & 255;
        $m = $startTime & 255;
        $n = $methodCode[21];
        $o = $methodCode[22];
        $p = intdiv($endTime, 4294967296) & 0xFF;
        $q = intdiv($startTime, 4294967296) & 0xFF;
        $r = $this->browserLength;

        $list = [
            44, $a, 0, 0, 0, 0, 24, $b, $n, 0, $c, $d, 0, 0, 0, 1, 0, 239,
            $e, $o, $f, $g, 0, 0, 0, 0, $h, 0, 0, 14, $i, $j, 0, $k, $m, 3, $p, 1,
            $q, 1, $r, 0, 0, 0,
        ];

        $check = 0;

        foreach ($list as $item) {
            $check ^= $item;
        }

        $bytes = array_merge($list, $this->browserCode, [$check]);

        return $this->rc4($this->toBytes($bytes), 'y');
    }

    /**
     * 参数与请求方法都做两轮 SM3（内层结果按字节喂给外层）。
     *
     * @return list<int>
     */
    private function paramsCode(string $params): array
    {
        return $this->sm3ToArray($this->sm3ToArray($params.self::END_STRING));
    }

    /**
     * @return list<int>
     */
    private function methodCode(string $method): array
    {
        return $this->sm3ToArray($this->sm3ToArray($method.self::END_STRING));
    }

    /**
     * @param  string|list<int>  $data
     * @return list<int>
     */
    private function sm3ToArray(string|array $data): array
    {
        $bytes = is_array($data) ? $this->toBytes($data) : $data;

        return array_values(unpack('C*', $this->sm3($bytes)));
    }

    /* ---------------- 编码 ---------------- */

    /**
     * 魔改 base64：每 3 个字节拼成 24 位，用自定义字符表映射。
     */
    private function encode(string $input): string
    {
        $charset = self::CHARSET;
        $length = strlen($input);
        $result = '';

        for ($i = 0; $i < $length; $i += 3) {
            $remaining = $length - $i;

            if ($remaining >= 3) {
                $n = (ord($input[$i]) << 16) | (ord($input[$i + 1]) << 8) | ord($input[$i + 2]);
                $result .= $charset[($n >> 18) & 63].$charset[($n >> 12) & 63]
                    .$charset[($n >> 6) & 63].$charset[$n & 63];
            } elseif ($remaining === 2) {
                $n = (ord($input[$i]) << 16) | (ord($input[$i + 1]) << 8);
                $result .= $charset[($n >> 18) & 63].$charset[($n >> 12) & 63].$charset[($n >> 6) & 63];
            } else {
                $n = ord($input[$i]) << 16;
                $result .= $charset[($n >> 18) & 63].$charset[($n >> 12) & 63];
            }
        }

        return $result.str_repeat('=', (4 - strlen($result) % 4) % 4);
    }

    /**
     * @param  list<int>  $bytes
     */
    private function toBytes(array $bytes): string
    {
        $out = '';

        foreach ($bytes as $byte) {
            $out .= chr($byte & 0xFF);
        }

        return $out;
    }

    private function rc4(string $plaintext, string $key): string
    {
        $state = range(0, 255);
        $keyLength = strlen($key);
        $j = 0;

        for ($i = 0; $i < 256; $i++) {
            $j = ($j + $state[$i] + ord($key[$i % $keyLength])) % 256;
            [$state[$i], $state[$j]] = [$state[$j], $state[$i]];
        }

        $i = 0;
        $j = 0;
        $length = strlen($plaintext);
        $out = '';

        for ($k = 0; $k < $length; $k++) {
            $i = ($i + 1) % 256;
            $j = ($j + $state[$i]) % 256;
            [$state[$i], $state[$j]] = [$state[$j], $state[$i]];
            $out .= chr($state[($state[$i] + $state[$j]) % 256] ^ ord($plaintext[$k]));
        }

        return $out;
    }

    /* ---------------- SM3 ---------------- */

    private static function p0(int $x): int
    {
        return ($x ^ self::rotl($x, 9) ^ self::rotl($x, 17)) & 0xFFFFFFFF;
    }

    private static function p1(int $x): int
    {
        return ($x ^ self::rotl($x, 15) ^ self::rotl($x, 23)) & 0xFFFFFFFF;
    }

    private static function rotl(int $x, int $n): int
    {
        $x &= 0xFFFFFFFF;
        $n %= 32;

        if ($n === 0) {
            return $x;
        }

        return (($x << $n) | ($x >> (32 - $n))) & 0xFFFFFFFF;
    }

    /**
     * SM3 摘要，返回 32 字节二进制串（GB/T 32905-2016）。
     */
    private function sm3(string $message): string
    {
        $bitLength = strlen($message) * 8;
        $message .= "\x80";

        while (strlen($message) % 64 !== 56) {
            $message .= "\x00";
        }

        $message .= pack('J', $bitLength);

        $v = [
            0x7380166F, 0x4914B2B9, 0x172442D7, 0xDA8A0600,
            0xA96F30BC, 0x163138AA, 0xE38DEE4D, 0xB0FB0E4E,
        ];

        foreach (str_split($message, 64) as $block) {
            $w = array_values(unpack('N16', $block));

            for ($j = 16; $j < 68; $j++) {
                $w[$j] = (self::p1($w[$j - 16] ^ $w[$j - 9] ^ self::rotl($w[$j - 3], 15))
                    ^ self::rotl($w[$j - 13], 7) ^ $w[$j - 6]) & 0xFFFFFFFF;
            }

            $w1 = [];

            for ($j = 0; $j < 64; $j++) {
                $w1[$j] = ($w[$j] ^ $w[$j + 4]) & 0xFFFFFFFF;
            }

            [$a, $b, $c, $d, $e, $f, $g, $h] = $v;

            for ($j = 0; $j < 64; $j++) {
                $t = $j < 16 ? 0x79CC4519 : 0x7A879D8A;
                $ss1 = self::rotl((self::rotl($a, 12) + $e + self::rotl($t, $j % 32)) & 0xFFFFFFFF, 7);
                $ss2 = $ss1 ^ self::rotl($a, 12);
                $ff = $j < 16 ? ($a ^ $b ^ $c) : (($a & $b) | ($a & $c) | ($b & $c));
                $gg = $j < 16 ? ($e ^ $f ^ $g) : (($e & $f) | (~$e & $g));
                $tt1 = ($ff + $d + $ss2 + $w1[$j]) & 0xFFFFFFFF;
                $tt2 = ($gg + $h + $ss1 + $w[$j]) & 0xFFFFFFFF;

                $d = $c;
                $c = self::rotl($b, 9);
                $b = $a;
                $a = $tt1;
                $h = $g;
                $g = self::rotl($f, 19);
                $f = $e;
                $e = self::p0($tt2);
            }

            $v = [
                $v[0] ^ $a, $v[1] ^ $b, $v[2] ^ $c, $v[3] ^ $d,
                $v[4] ^ $e, $v[5] ^ $f, $v[6] ^ $g, $v[7] ^ $h,
            ];

            foreach ($v as $index => $value) {
                $v[$index] = $value & 0xFFFFFFFF;
            }
        }

        return pack('N8', ...$v);
    }
}
