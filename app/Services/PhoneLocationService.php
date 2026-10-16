<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;
use Shitoudev\Phone\PhoneLocation;

/**
 * 手机号码归属地：按前 7 位号段查省 / 市 / 邮编 / 区号 / 运营商。
 *
 * 数据用 shitoudev/phone-location 随包分发的 phone.dat（与 lovedboy/phone 同一二进制格式），
 * 全部离线读取，不联网、不外发号码。
 *
 * 这里没有直接用包里的 PhoneLocation::find()，因为它有两个问题：
 *  1. 二分查找写成 `while ($leftPos < $rightPos - 1)`，索引第 0 项永远读不到，
 *     而第 0 项正好是最小的号段 1300000（130 开头的一片号码查不出来）；
 *  2. 运营商表只到 6（移动 / 联通 / 电信及三家虚拟运营商），缺 7 = 中国广电（192 号段）。
 * 所以自己按同样的格式读索引，查询与运营商名称都补齐。
 */
class PhoneLocationService
{
    /**
     * 单次输入允许的最大字符数（含空格、+86 等前缀）。
     */
    public const MAX_INPUT_LENGTH = 32;

    /**
     * 索引项固定 9 字节：4 字节号段 + 4 字节记录偏移 + 1 字节运营商编号。
     */
    private const INDEX_ENTRY_SIZE = 9;

    /**
     * 运营商编号 → 名称（数据文件里的 sp 字段就是这个编号）。
     */
    private const PROVIDERS = [
        1 => '中国移动',
        2 => '中国联通',
        3 => '中国电信',
        4 => '电信虚拟运营商',
        5 => '联通虚拟运营商',
        6 => '移动虚拟运营商',
        7 => '中国广电',
    ];

    /**
     * 虚拟运营商编号（170 / 171 / 162 / 165 等转售号段）。
     */
    private const VIRTUAL_PROVIDERS = [4, 5, 6];

    private mixed $handle = null;

    private int $indexBegin = 0;

    private int $total = 0;

    /**
     * 解析一个手机号码的归属地。
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException 号码格式非法时抛出，消息可直接展示给用户
     */
    public function lookup(string $input): array
    {
        $phone = $this->normalize($input);

        if ($phone === '') {
            throw new InvalidArgumentException('请输入需要查询的手机号码。');
        }

        if (strlen($phone) !== 11) {
            throw new InvalidArgumentException('手机号码应为 11 位数字（可带 +86 前缀或空格、连字符）。');
        }

        if (! preg_match('/^1[3-9]\d{9}$/', $phone)) {
            throw new InvalidArgumentException('号码格式不正确：应为 1 开头的 11 位数字，第二位为 3 - 9。');
        }

        $prefix = (int) substr($phone, 0, 7);
        $entry = $this->findPrefix($prefix);

        $notes = [
            '归属地取号码前 7 位号段，表示号码的开户地（发卡地），不是当前所在地。',
            '2019 年 11 月起已开放携号转网，运营商可能与实际不符。',
        ];

        if ($entry === null) {
            $notes[] = "号段库中没有 {$prefix} 这个号段（7 位粒度），可能是较新的号段或虚拟号段，暂时查不到。";

            return [
                'phone' => $phone,
                'prefix' => (string) $prefix,
                'found' => false,
                'province' => null,
                'city' => null,
                'region_text' => null,
                'carrier' => null,
                'carrier_virtual' => false,
                'postcode' => null,
                'area_code' => null,
                'notes' => $notes,
            ];
        }

        $type = $entry['type'];
        $carrier = self::PROVIDERS[$type] ?? null;
        $virtual = in_array($type, self::VIRTUAL_PROVIDERS, true);

        if ($carrier === null) {
            $notes[] = "号段库里的运营商编号 {$type} 尚无对应名称，只能给出发卡地。";
        }

        if ($virtual) {
            $notes[] = '这是虚拟运营商（转售）号段，实际服务由基础运营商网络承载。';
        }

        return [
            'phone' => $phone,
            'prefix' => (string) $prefix,
            'found' => true,
            'province' => $entry['province'],
            'city' => $entry['city'],
            'region_text' => $this->regionText($entry['province'], $entry['city']),
            'carrier' => $carrier,
            'carrier_virtual' => $virtual,
            'postcode' => $this->postcode($entry['postcode']),
            'area_code' => $entry['area_code'] === '' ? null : $entry['area_code'],
            'notes' => $notes,
        ];
    }

    /**
     * 号段库概况：用于页面展示数据来源与规模。
     *
     * @return array{prefixes: int, file: string}
     */
    public function databaseInfo(): array
    {
        $this->open();

        return [
            'prefixes' => $this->total,
            'file' => basename($this->path()),
        ];
    }

    /**
     * 去掉空格、连字符与国际前缀，只留下号码数字。
     */
    protected function normalize(string $input): string
    {
        $digits = (string) preg_replace('/\D+/', '', trim($input));

        // +86 / 0086 / 86 前缀：只在补上后仍是 11 位时才剥掉，避免误删号码本身
        foreach (['0086', '86'] as $prefix) {
            if (str_starts_with($digits, $prefix) && strlen($digits) - strlen($prefix) === 11) {
                return substr($digits, strlen($prefix));
            }
        }

        return $digits;
    }

    /**
     * 省级与市级同名时（北京 / 上海 / 重庆 / 天津）只显示一次。
     */
    protected function regionText(?string $province, ?string $city): ?string
    {
        if ($province === null || $province === '') {
            return $city === '' ? null : $city;
        }

        if ($city === null || $city === '' || $city === $province) {
            return $province;
        }

        return $province.' '.$city;
    }

    /**
     * 数据里有少量邮编漏了前导零（张家口 75000、唐山 63000），补齐 6 位。
     */
    protected function postcode(?string $postcode): ?string
    {
        $postcode = trim((string) $postcode);

        if ($postcode === '') {
            return null;
        }

        return str_pad($postcode, 6, '0', STR_PAD_LEFT);
    }

    /**
     * 二分查找 7 位号段，命中返回记录内容与运营商编号。
     *
     * @return array{province: string, city: string, postcode: string, area_code: string, type: int}|null
     */
    protected function findPrefix(int $prefix): ?array
    {
        $this->open();

        $low = 0;
        $high = $this->total - 1;

        while ($low <= $high) {
            $mid = intdiv($low + $high, 2);

            fseek($this->handle, $this->indexBegin + $mid * self::INDEX_ENTRY_SIZE);

            // 索引项：4 字节号段 + 4 字节记录偏移（均为小端无符号长整）+ 1 字节运营商编号
            $entry = unpack('Vprefix/Voffset/Ctype', (string) fread($this->handle, self::INDEX_ENTRY_SIZE));

            if ($entry['prefix'] === $prefix) {
                return [
                    ...$this->recordOf($entry['offset']),
                    'type' => $entry['type'],
                ];
            }

            if ($entry['prefix'] < $prefix) {
                $low = $mid + 1;
            } else {
                $high = $mid - 1;
            }
        }

        return null;
    }

    /**
     * 读取记录串（以 NUL 结尾）：省 | 市 | 邮编 | 区号。
     *
     * @return array{province: string, city: string, postcode: string, area_code: string}
     */
    protected function recordOf(int $offset): array
    {
        fseek($this->handle, $offset);

        $text = '';

        while (($chunk = fread($this->handle, 1)) !== false && $chunk !== "\0" && $chunk !== '') {
            $text .= $chunk;
        }

        [$province, $city, $postcode, $areaCode] = array_pad(explode('|', $text, 4), 4, '');

        return [
            'province' => $province,
            'city' => $city,
            'postcode' => $postcode,
            'area_code' => $areaCode,
        ];
    }

    /**
     * 打开数据文件并读出索引区起始位置与条目数（同一个请求内只做一次）。
     */
    protected function open(): void
    {
        if ($this->handle !== null) {
            return;
        }

        $path = $this->path();
        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("手机号段库读取失败：{$path}");
        }

        // 4 字节文件头之后是索引区起始偏移；数据文件是小端序（x86 上生成），
        // 这里用 V（小端无符号长整）而不是 L（本机字节序），换平台也不会读错。
        fseek($handle, 4);
        $this->indexBegin = (int) unpack('V', (string) fread($handle, 4))[1];
        $this->total = intdiv(filesize($path) - $this->indexBegin, self::INDEX_ENTRY_SIZE);
        $this->handle = $handle;
    }

    /**
     * 号段库文件路径由包自己声明，随 composer 更新一起换新。
     */
    protected function path(): string
    {
        return PhoneLocation::DATA_FILE;
    }

    public function __destruct()
    {
        if (is_resource($this->handle)) {
            fclose($this->handle);
        }
    }
}
