<?php

namespace App\Services;

use InvalidArgumentException;
use Overtrue\Pinyin\Pinyin;

/**
 * 汉字转拼音，基于 overtrue/pinyin 的词库处理多音字。
 */
class PinyinService
{
    /**
     * 转换模式。
     */
    public const MODES = ['sentence', 'phrase', 'full', 'name', 'abbr', 'permalink', 'chars'];

    /**
     * 声调风格。
     */
    public const TONES = ['symbol', 'number', 'none'];

    /**
     * 允许的分隔符。
     */
    public const SEPARATORS = ['', ' ', '-', '_', '.', '/'];

    /**
     * 分隔符别名，none 表示不加分隔符。
     */
    public const SEPARATOR_ALIASES = ['none' => '', 'space' => ' ', 'dash' => '-', 'underscore' => '_', 'dot' => '.', 'slash' => '/'];

    /**
     * 单次请求最大字符数。
     */
    public const MAX_LENGTH = 3000;

    /**
     * @return array{output: string, items: array<int, string>, mode: string, tone: string, separator: string, length: int}
     */
    public function convert(
        string $text,
        string $mode = 'sentence',
        string $tone = 'symbol',
        ?string $separator = null,
        bool $uppercase = false,
        bool $capitalize = false,
    ): array {
        $text = $this->normalize($text);
        $mode = in_array($mode, self::MODES, true) ? $mode : 'sentence';
        $tone = in_array($tone, self::TONES, true) ? $tone : 'symbol';
        $separator = $this->resolveSeparator($separator, $mode);

        if ($mode === 'permalink') {
            $delimiter = in_array($separator, ['', '-', '_', '.'], true) ? $separator : '-';
            $output = Pinyin::permalink($text, $delimiter);
            $items = $delimiter === '' ? [$output] : explode($delimiter, $output);
        } else {
            $items = $this->items($text, $mode, $tone);
            $output = implode($separator, $items);
        }

        return [
            'output' => $this->applyCase($output, $uppercase, $capitalize),
            'items' => $items,
            'mode' => $mode,
            'tone' => $mode === 'abbr' || $mode === 'permalink' ? 'none' : $tone,
            'separator' => $separator,
            'length' => mb_strlen($text),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function items(string $text, string $mode, string $tone): array
    {
        $collection = match ($mode) {
            'phrase' => Pinyin::phrase($text, $tone),
            'full' => Pinyin::fullSentence($text, $tone),
            'name' => Pinyin::name($text, $tone),
            'abbr' => Pinyin::abbr($text),
            'chars' => Pinyin::chars($text, $tone),
            default => Pinyin::sentence($text, $tone),
        };

        return array_values(array_map('strval', $collection->all()));
    }

    /**
     * 解析分隔符：未指定时首字母模式默认不分隔，其余默认空格。
     */
    protected function resolveSeparator(?string $separator, string $mode): string
    {
        if ($separator === null) {
            return $mode === 'abbr' ? '' : ' ';
        }

        $separator = self::SEPARATOR_ALIASES[$separator] ?? $separator;

        return in_array($separator, self::SEPARATORS, true) ? $separator : ' ';
    }

    protected function applyCase(string $text, bool $uppercase, bool $capitalize): string
    {
        if ($uppercase) {
            return mb_strtoupper($text);
        }

        return $capitalize ? mb_convert_case($text, MB_CASE_TITLE) : $text;
    }

    protected function normalize(string $text): string
    {
        $text = trim($text);

        if ($text === '') {
            throw new InvalidArgumentException('请输入需要转换的汉字内容。');
        }

        if (mb_strlen($text) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('内容过长，单次最多支持 '.self::MAX_LENGTH.' 个字符。');
        }

        return $text;
    }
}
