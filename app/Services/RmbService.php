<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * 人民币金额大写转换（数字 ⇄ 中文大写）。
 *
 * 全程使用字符串运算，避免浮点误差；数字与中文之间可双向转换。
 */
class RmbService
{
    private const DIGITS = ['零', '壹', '贰', '叁', '肆', '伍', '陆', '柒', '捌', '玖'];

    private const SMALL_UNITS = ['', '拾', '佰', '仟'];

    private const SECTION_UNITS = ['', '万', '亿', '万亿'];

    private const NUMBER_MAP = [
        '零' => 0, '壹' => 1, '贰' => 2, '叁' => 3, '肆' => 4, '伍' => 5, '陆' => 6, '柒' => 7, '捌' => 8, '玖' => 9,
        '一' => 1, '二' => 2, '两' => 2, '三' => 3, '四' => 4, '五' => 5, '六' => 6, '七' => 7, '八' => 8, '九' => 9,
    ];

    /**
     * 最多 16 位整数部分，即 9999 万亿元。
     */
    public const MAX_INTEGER_DIGITS = 16;

    /**
     * 阿拉伯数字 → 中文大写。
     *
     * @return array{output: string, normalized: string, negative: bool, integer: string, decimals: string}
     */
    public function toUpper(string $amount): array
    {
        [$negative, $integer, $decimals] = $this->normalizeAmount($amount);

        [$integer, $decimals] = $this->roundToTwo($integer, $decimals);

        $jiao = (int) $decimals[0];
        $fen = (int) $decimals[1];
        $yuanText = $this->integerToChinese($integer);

        if ($yuanText === '' && $jiao === 0 && $fen === 0) {
            return [
                'output' => '零元整',
                'normalized' => '0.00',
                'negative' => false,
                'integer' => '0',
                'decimals' => '00',
            ];
        }

        $text = $yuanText === '' ? '' : $yuanText.'元';

        if ($jiao === 0 && $fen === 0) {
            $text .= '整';
        } elseif ($jiao === 0) {
            $text .= ($yuanText === '' ? '' : '零').self::DIGITS[$fen].'分';
        } elseif ($fen === 0) {
            $text .= self::DIGITS[$jiao].'角整';
        } else {
            $text .= self::DIGITS[$jiao].'角'.self::DIGITS[$fen].'分';
        }

        return [
            'output' => ($negative ? '负' : '').$text,
            'normalized' => ($negative ? '-' : '').$this->trimInteger($integer).'.'.$decimals,
            'negative' => $negative,
            'integer' => $this->trimInteger($integer),
            'decimals' => $decimals,
        ];
    }

    /**
     * 中文大写 → 阿拉伯数字（保留两位小数）。
     *
     * @return array{output: string, negative: bool}
     */
    public function toNumber(string $text): array
    {
        $source = str_replace(['人民币', '￥', '¥', ' ', '，', ','], '', trim($text));

        if ($source === '') {
            throw new InvalidArgumentException('请输入中文大写金额。');
        }

        $negative = str_starts_with($source, '负');
        $source = $negative ? mb_substr($source, 1) : $source;

        $total = 0;
        $section = 0;
        $current = 0;
        $decimal = 0.0;

        foreach (mb_str_split($source) as $char) {
            if (array_key_exists($char, self::NUMBER_MAP)) {
                $current = self::NUMBER_MAP[$char];

                continue;
            }

            match ($char) {
                '拾', '十' => $section += ($current ?: 1) * 10,
                '佰', '百' => $section += ($current ?: 1) * 100,
                '仟', '千' => $section += ($current ?: 1) * 1000,
                '万' => $section = ($section + $current) * 10000,
                '亿' => [$total, $section, $current] = [($total + $section + $current) * 100000000, 0, 0],
                '元', '圆' => [$total, $section, $current] = [$total + $section + $current, 0, 0],
                '角' => [$decimal, $current] = [$decimal + $current * 0.1, 0],
                '分' => [$decimal, $current] = [$decimal + $current * 0.01, 0],
                '零', '整', '正' => null,
                default => throw new InvalidArgumentException("无法识别的内容：“{$char}”"),
            };

            if (in_array($char, ['拾', '十', '佰', '百', '仟', '千', '万', '亿'], true)) {
                $current = 0;
            }
        }

        $total += $section + $current;
        $amount = $total + round($decimal, 2);

        return [
            'output' => ($negative && $amount != 0 ? '-' : '').number_format($amount, 2, '.', ''),
            'negative' => $negative && $amount != 0,
        ];
    }

    /**
     * @return array{0: bool, 1: string, 2: string}
     */
    protected function normalizeAmount(string $amount): array
    {
        $source = str_replace([',', '，', ' ', '　'], '', trim($amount));

        if ($source === '') {
            throw new InvalidArgumentException('请输入金额数字。');
        }

        if (! preg_match('/^-?\d*(\.\d*)?$/', $source) || ! preg_match('/\d/', $source)) {
            throw new InvalidArgumentException('金额格式不正确，仅支持数字、小数点与负号。');
        }

        $negative = str_starts_with($source, '-');
        $source = ltrim($source, '-');
        $parts = array_pad(explode('.', $source, 2), 2, '');
        $integer = ltrim($parts[0] === '' ? '0' : $parts[0], '0');
        $integer = $integer === '' ? '0' : $integer;
        $decimals = $parts[1];

        if (strlen($integer) > self::MAX_INTEGER_DIGITS) {
            throw new InvalidArgumentException('金额过大，最大支持 9999 万亿元。');
        }

        return [$negative, $integer, $decimals];
    }

    /**
     * 四舍五入到两位小数，返回 [整数部分, 两位小数]。
     *
     * @return array{0: string, 1: string}
     */
    protected function roundToTwo(string $integer, string $decimals): array
    {
        $padded = str_pad($decimals, 3, '0');
        $keep = substr($padded, 0, 2);
        $next = (int) $padded[2];

        if ($next >= 5) {
            $carry = (string) ((int) $keep + 1);

            if (strlen($carry) > 2) {
                $keep = '00';
                $integer = $this->increment($integer);
            } else {
                $keep = str_pad($carry, 2, '0', STR_PAD_LEFT);
            }
        }

        return [$integer, $keep];
    }

    /**
     * 数字字符串加一。
     */
    protected function increment(string $number): string
    {
        $digits = str_split($number);
        $carry = 1;

        for ($index = count($digits) - 1; $index >= 0 && $carry === 1; $index--) {
            $value = (int) $digits[$index] + $carry;
            $digits[$index] = (string) ($value % 10);
            $carry = $value >= 10 ? 1 : 0;
        }

        return ($carry === 1 ? '1' : '').implode('', $digits);
    }

    protected function trimInteger(string $integer): string
    {
        $trimmed = ltrim($integer, '0');

        return $trimmed === '' ? '0' : $trimmed;
    }

    /**
     * 整数部分 → 中文大写（不含“元”）。
     */
    protected function integerToChinese(string $integer): string
    {
        $integer = $this->trimInteger($integer);

        if ($integer === '0') {
            return '';
        }

        $sections = [];

        for ($offset = strlen($integer); $offset > 0; $offset -= 4) {
            $start = max(0, $offset - 4);
            $sections[] = substr($integer, $start, $offset - $start);
        }

        $result = '';
        $pendingZero = false;

        for ($index = count($sections) - 1; $index >= 0; $index--) {
            $chunk = $sections[$index];
            $text = $this->sectionToChinese($chunk);
            $unit = self::SECTION_UNITS[$index] ?? '';

            if ($text === '') {
                $pendingZero = $result !== '';

                continue;
            }

            if ($result !== '' && ($pendingZero || $chunk[0] === '0')) {
                $result .= '零';
            }

            $result .= $text.$unit;
            $pendingZero = false;
        }

        return $result;
    }

    /**
     * 单节（最多 4 位）→ 中文大写。
     */
    protected function sectionToChinese(string $chunk): string
    {
        $length = strlen($chunk);
        $text = '';
        $pendingZero = false;

        for ($index = 0; $index < $length; $index++) {
            $digit = (int) $chunk[$index];
            $unitIndex = $length - $index - 1;

            if ($digit === 0) {
                if ($text !== '') {
                    $pendingZero = true;
                }

                continue;
            }

            if ($pendingZero) {
                $text .= '零';
                $pendingZero = false;
            }

            $text .= self::DIGITS[$digit].self::SMALL_UNITS[$unitIndex];
        }

        return $text;
    }
}
