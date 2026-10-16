<?php

namespace App\Services;

use Hejunjie\ChinaDivision\Division;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * 身份证解析：归属地（省 / 市 / 区县）、性别、出生日期、周岁与校验位。
 *
 * 区划数据来自 hejunjie/china-division（现行 + 历史 + 变更映射），全部离线计算，
 * 不联网、不落库原始号码；写入使用记录的只是脱敏号码（前 6 位 + 后 4 位）。
 */
class ChinaIdCardService
{
    /**
     * 单次输入允许的最大字符数（含空格、分隔符）。
     */
    public const MAX_INPUT_LENGTH = 32;

    /**
     * 这些「市级」名称只是占位，拼地址时要跳过（直辖市、省直辖县级行政区划）。
     */
    private const PLACEHOLDER_UNITS = ['市辖区', '省直辖行政单位', '省直辖县级行政区划'];

    /**
     * 校验位权重与余数映射（GB 11643-1999）。
     */
    private const WEIGHTS = [7, 9, 10, 5, 8, 4, 2, 1, 6, 3, 7, 9, 10, 5, 8, 4, 2];

    private const CHECKSUM_MAP = ['1', '0', 'X', '9', '8', '7', '6', '5', '4', '3', '2'];

    /**
     * 解析一个 18 位（或 15 位）身份证号码。
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException 号码格式非法时抛出，消息可直接展示给用户
     */
    public function parse(string $input): array
    {
        $id = $this->normalize($input);

        if ($id === '') {
            throw new InvalidArgumentException('请输入需要解析的身份证号码。');
        }

        if (! preg_match('/^(?:\d{15}|\d{17}[\dX])$/', $id)) {
            throw new InvalidArgumentException('号码格式不正确：应为 15 位数字，或 18 位数字（最后一位可以是 X）。');
        }

        $isLegacy = strlen($id) === 15;
        $code = substr($id, 0, 6);

        // 身份证前 6 位是县（区）级代码，末两位不可能是 00
        if (substr($code, 4, 2) === '00') {
            throw new InvalidArgumentException('号码格式不正确：前 6 位为县（区）级行政区划代码，末两位不会是 00。');
        }

        $birthday = $isLegacy ? '19'.substr($id, 6, 6) : substr($id, 6, 8);
        $birthdayAt = $this->birthdayOf($birthday);

        // 顺序码末位定性别：18 位取第 17 位，15 位取第 15 位
        $genderDigit = (int) ($isLegacy ? $id[14] : $id[16]);
        $expected = $isLegacy ? null : $this->checkDigit(substr($id, 0, 17));
        $checksumValid = $isLegacy || $id[17] === $expected;

        $region = $this->resolveRegion($code);

        $notes = ['身份证前 6 位是户口所在县（区）的行政区划代码，不代表出生地或现居住地。'];

        if ($isLegacy) {
            $notes[] = '这是 15 位旧号码，出生年份按「19」补足，本身不含校验位。';
        } elseif (! $checksumValid) {
            $notes[] = "校验位应为 {$expected}，当前为 {$id[17]}，号码可能有误。";
        }

        if ($birthdayAt->isFuture()) {
            $notes[] = '出生日期晚于今天，号码可能有误。';
        }

        if ($region['status'] === 'history') {
            $notes[] = '该行政区划代码已不在最新区划表中（已撤销、改名或并入其他区划），名称取自历史数据。';
        } elseif ($region['status'] === 'unknown') {
            $notes[] = '行政区划表中没有这个县（区）代码，可能是历史号码或输入有误。';
        }

        if ($region['city'] === null && $region['area'] !== null && ! $this->isMunicipality($code)) {
            $notes[] = '该县（区）由省（或自治区）直接管辖，没有地级市上级。';
        }

        return [
            'id_masked' => $this->maskId($id),
            'length' => strlen($id),
            'is_legacy' => $isLegacy,
            'valid' => $checksumValid && $region['area'] !== null,
            'checksum' => [
                'applicable' => ! $isLegacy,
                'valid' => $checksumValid,
                'expected' => $expected,
                'actual' => $isLegacy ? null : $id[17],
            ],
            'code' => $code,
            'province' => $region['province'],
            'city' => $region['city'],
            'area' => $region['area'],
            'region_text' => $region['text'],
            'region_status' => $region['status'],
            'region_status_label' => $region['status_label'],
            'changed_to' => $region['changed_to'],
            'gender' => $genderDigit % 2 === 1 ? '男' : '女',
            'birthday' => $birthdayAt->format('Y-m-d'),
            'birthday_text' => $birthdayAt->format('Y 年 n 月 j 日'),
            'age' => $this->ageOf($birthdayAt),
            'notes' => $notes,
        ];
    }

    /**
     * 去掉空格与分隔符并转成大写，便于直接粘贴带格式的号码。
     */
    protected function normalize(string $input): string
    {
        return strtoupper((string) preg_replace('/[\s\-—–·]+/u', '', trim($input)));
    }

    /**
     * 脱敏：保留前 6 位（区划代码）与后 4 位，中间一律打码。
     */
    public function maskId(string $id): string
    {
        $length = strlen($id);

        if ($length <= 10) {
            return str_repeat('*', $length);
        }

        return substr($id, 0, 6).str_repeat('*', $length - 10).substr($id, -4);
    }

    /**
     * 出生日期串（YYYYMMDD）转 Carbon，顺带校验日期是否真实存在。
     */
    protected function birthdayOf(string $digits): Carbon
    {
        $year = (int) substr($digits, 0, 4);
        $month = (int) substr($digits, 4, 2);
        $day = (int) substr($digits, 6, 2);

        if ($year < 1900 || ! checkdate($month, $day, $year)) {
            throw new InvalidArgumentException('号码中的出生日期不是一个有效日期。');
        }

        return Carbon::create($year, $month, $day, 0, 0, 0);
    }

    protected function ageOf(Carbon $birthday): int
    {
        $today = Carbon::today();

        if ($birthday->isAfter($today)) {
            return 0;
        }

        return $today->year - $birthday->year
            - ($today->format('md') < $birthday->format('md') ? 1 : 0);
    }

    /**
     * 计算第 18 位校验位。
     */
    protected function checkDigit(string $first17): string
    {
        $sum = 0;

        for ($index = 0; $index < 17; $index++) {
            $sum += (int) $first17[$index] * self::WEIGHTS[$index];
        }

        return self::CHECKSUM_MAP[$sum % 11];
    }

    /**
     * 按 6 位代码查省 / 市 / 区县：先查现行区划表，缺失时回退历史数据。
     *
     * @return array{province: string|null, city: string|null, area: string|null, text: string|null, status: string, status_label: string, changed_to: array<int, array{code: string, name: string|null}>}
     */
    protected function resolveRegion(string $code): array
    {
        $data = Division::getData();
        $history = null;

        $provinceCode = substr($code, 0, 2).'0000';
        $cityCode = substr($code, 0, 4).'00';

        $province = $data[$provinceCode] ?? null;
        $city = $data[$cityCode] ?? null;
        $area = $data[$code] ?? null;
        $status = 'current';

        if ($area === null) {
            $history = Division::getHistory();
            $area = $history[$code] ?? null;
            $status = $area === null ? 'unknown' : 'history';
        }

        // 市级与省级在现行表里缺失时（直辖市、省直辖县级行政区划）再翻历史表
        if ($city === null || $province === null) {
            $history ??= Division::getHistory();
            $city ??= $history[$cityCode] ?? null;
            $province ??= $history[$provinceCode] ?? null;
        }

        return [
            'province' => $province,
            'city' => $city,
            'area' => $area,
            'text' => $this->regionText($province, $city, $area),
            'status' => $status,
            'status_label' => match ($status) {
                'history' => '历史区划（已撤销 / 变更）',
                'unknown' => '未收录的区划代码',
                default => '现行有效区划',
            },
            'changed_to' => $status === 'history' ? $this->changedTo($code) : [],
        ];
    }

    /**
     * 拼出可读地址：占位级（市辖区等）跳过，避免出现「北京市市辖区东城区」。
     */
    protected function regionText(?string $province, ?string $city, ?string $area): ?string
    {
        $text = implode('', array_filter([
            $province,
            in_array($city, self::PLACEHOLDER_UNITS, true) ? null : $city,
            $area,
        ], fn (?string $part) => filled($part)));

        return $text === '' ? null : $text;
    }

    /**
     * 历史代码的后续去向（来自变更映射表），最多列 5 个。
     *
     * @return array<int, array{code: string, name: string|null}>
     */
    protected function changedTo(string $code): array
    {
        $targets = Division::getDiff()[$code] ?? [];

        if ($targets === []) {
            return [];
        }

        $data = Division::getData();
        $history = Division::getHistory();

        return array_values(array_map(
            fn (string $target) => [
                'code' => $target,
                'name' => $data[$target] ?? $history[$target] ?? null,
            ],
            array_slice($targets, 0, 5),
        ));
    }

    /**
     * 是否为直辖市（北京 / 天津 / 上海 / 重庆）：这些地方的区县直接挂在省级下。
     */
    protected function isMunicipality(string $code): bool
    {
        return in_array(substr($code, 0, 2), ['11', '12', '31', '50'], true);
    }

    /**
     * 区划数据概况：用于页面展示数据来源与规模。
     *
     * @return array{divisions: int, history: int}
     */
    public function databaseInfo(): array
    {
        return [
            'divisions' => count(Division::getData()),
            'history' => count(Division::getHistory()),
        ];
    }
}
