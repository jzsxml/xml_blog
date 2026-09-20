<?php

namespace App\Services;

use InvalidArgumentException;
use Overtrue\PHPOpenCC\OpenCC;

/**
 * 简繁转换，基于 OpenCC 词典，支持词汇级别的地区用词转换。
 */
class ChineseConverterService
{
    /**
     * 简体 → 其他
     */
    public const SIMPLIFIED_STRATEGIES = [
        'S2T' => '简体 → 繁体',
        'S2TW' => '简体 → 台湾正体',
        'S2TWP' => '简体 → 台湾正体（含词汇本地化）',
        'S2HK' => '简体 → 香港繁体',
        'S2JP' => '简体 → 日本新字体',
    ];

    /**
     * 繁体 / 其他 → 简体
     */
    public const TRADITIONAL_STRATEGIES = [
        'T2S' => '繁体 → 简体',
        'TW2S' => '台湾正体 → 简体',
        'TW2SP' => '台湾正体 → 简体（含词汇本地化）',
        'HK2S' => '香港繁体 → 简体',
        'JP2S' => '日本新字体 → 简体',
    ];

    /**
     * 其他互转
     */
    public const OTHER_STRATEGIES = [
        'T2TW' => '繁体 → 台湾正体',
        'TW2T' => '台湾正体 → 繁体',
        'T2HK' => '繁体 → 香港繁体',
        'HK2T' => '香港繁体 → 繁体',
        'T2JP' => '繁体 → 日本新字体',
        'JP2T' => '日本新字体 → 繁体',
    ];

    /**
     * 反向策略映射，用于页面的“反向转换”。
     */
    public const REVERSE_MAP = [
        'S2T' => 'T2S',
        'S2TW' => 'TW2S',
        'S2TWP' => 'TW2SP',
        'S2HK' => 'HK2S',
        'S2JP' => 'JP2S',
        'T2S' => 'S2T',
        'TW2S' => 'S2TW',
        'TW2SP' => 'S2TWP',
        'HK2S' => 'S2HK',
        'JP2S' => 'S2JP',
        'T2TW' => 'TW2T',
        'TW2T' => 'T2TW',
        'T2HK' => 'HK2T',
        'HK2T' => 'T2HK',
        'T2JP' => 'JP2T',
        'JP2T' => 'T2JP',
    ];

    public const MAX_LENGTH = 5000;

    /**
     * @return array{output: string, strategy: string, reverse: string|null, length: int}
     */
    public function convert(string $text, string $strategy = 'S2T'): array
    {
        $text = trim($text);

        if ($text === '') {
            throw new InvalidArgumentException('请输入需要转换的内容。');
        }

        if (mb_strlen($text) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('内容过长，单次最多支持 '.self::MAX_LENGTH.' 个字符。');
        }

        $strategy = strtoupper($strategy);

        if (! array_key_exists($strategy, self::REVERSE_MAP)) {
            throw new InvalidArgumentException("不支持的转换策略：{$strategy}");
        }

        return [
            'output' => (string) OpenCC::convert($text, $strategy),
            'strategy' => $strategy,
            'reverse' => self::REVERSE_MAP[$strategy],
            'length' => mb_strlen($text),
        ];
    }
}
