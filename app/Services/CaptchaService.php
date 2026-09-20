<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * 轻量图片验证码。
 *
 * 答案只保存在服务端缓存中（不随响应下发），校验通过后立即作废，属一次性凭证。
 * 使用 GD 生成 PNG 像素图（字符逐字随机旋转、叠加干扰线与噪点），
 * 因此响应里不存在任何可被脚本直接读取的字符；未安装 GD 时自动降级为算术题。
 */
class CaptchaService
{
    /**
     * 字符集：去掉 0/O、1/I/L 等易混淆字符。
     */
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /**
     * 文字配色（RGB）。
     */
    private const COLORS = [
        [15, 23, 42],
        [29, 78, 216],
        [15, 118, 110],
        [185, 28, 28],
        [124, 58, 237],
        [161, 98, 7],
    ];

    private const WIDTH = 168;

    private const HEIGHT = 60;

    /**
     * 生成验证码：返回挑战 ID 与图片（或算术题），答案写入缓存。
     *
     * @return array{challenge: string, type: string, image: ?string, question: ?string, hint: string, ttl: int}
     */
    public function issue(int $ttl = 300, int $tries = 5, int $length = 4): array
    {
        $ttl = max(30, $ttl);
        $length = max(3, min(6, $length));
        $challenge = (string) Str::uuid();

        if ($this->canRenderImage()) {
            $code = $this->randomCode($length);
            $media = [
                'type' => 'image',
                'image' => $this->renderImage($code),
                'question' => null,
                'hint' => "请输入图中的 {$length} 个字符（不区分大小写，点击图片可刷新）",
            ];
        } else {
            [$code, $question] = $this->arithmetic();
            $media = [
                'type' => 'arithmetic',
                'image' => null,
                'question' => $question,
                'hint' => '服务器未安装 GD 扩展，已改用算术题验证，请输入计算结果',
            ];
        }

        Cache::put($this->key($challenge), [
            'answer' => strtoupper($code),
            'tries' => 0,
            'max' => max(1, $tries),
            'ttl' => $ttl,
        ], $ttl);

        return [
            'challenge' => $challenge,
            ...$media,
            'ttl' => $ttl,
        ];
    }

    /**
     * 校验验证码。
     *
     * @return array{ok: bool, consumed: bool, message: string}
     */
    public function verify(string $challenge, string $input): array
    {
        $challenge = trim($challenge);
        $input = strtoupper((string) preg_replace('/[\s\x{3000}]+/u', '', $input));

        if ($challenge === '') {
            return ['ok' => false, 'consumed' => false, 'message' => '请先点击图片获取验证码。'];
        }

        $payload = Cache::get($this->key($challenge));

        if (! is_array($payload)) {
            return ['ok' => false, 'consumed' => true, 'message' => '验证码已过期，请点击图片刷新后重试。'];
        }

        if ($input === '') {
            return ['ok' => false, 'consumed' => false, 'message' => '请输入图中的验证码。'];
        }

        if (hash_equals((string) $payload['answer'], $input)) {
            Cache::forget($this->key($challenge));

            return ['ok' => true, 'consumed' => true, 'message' => '验证通过。'];
        }

        $tries = (int) $payload['tries'] + 1;

        if ($tries >= (int) $payload['max']) {
            Cache::forget($this->key($challenge));

            return ['ok' => false, 'consumed' => true, 'message' => '验证码错误次数过多，已自动刷新，请重新输入。'];
        }

        $payload['tries'] = $tries;
        Cache::put($this->key($challenge), $payload, (int) $payload['ttl']);

        $remaining = (int) $payload['max'] - $tries;

        return [
            'ok' => false,
            'consumed' => false,
            'message' => "验证码不正确，还可以再试 {$remaining} 次。",
        ];
    }

    /**
     * 缓存的键名。
     */
    public function key(string $challenge): string
    {
        return 'video-parse:captcha:'.$challenge;
    }

    /**
     * 是否具备生成图片验证码的条件。
     */
    public function canRenderImage(): bool
    {
        return function_exists('imagecreatetruecolor')
            && function_exists('imagestring')
            && function_exists('imagepng');
    }

    /**
     * 随机字符（使用加密安全随机数）。
     */
    protected function randomCode(int $length): string
    {
        $alphabet = self::ALPHABET;
        $max = strlen($alphabet) - 1;
        $code = '';

        for ($index = 0; $index < $length; ++$index) {
            $code .= $alphabet[random_int(0, $max)];
        }

        return $code;
    }

    /**
     * 兜底：算术验证码（未安装 GD 时使用）。
     *
     * @return array{0: string, 1: string}
     */
    protected function arithmetic(): array
    {
        $left = random_int(11, 89);
        $right = random_int(2, 9);

        return match (random_int(0, 2)) {
            0 => [(string) ($left + $right), "{$left} + {$right} = ?"],
            1 => [(string) ($left - $right), "{$left} − {$right} = ?"],
            default => [(string) ($left * $right), "{$left} × {$right} = ?"],
        };
    }

    /**
     * 渲染 PNG 验证码，返回可直接放进 img[src] 的 Data URI。
     */
    protected function renderImage(string $code): string
    {
        $width = self::WIDTH;
        $height = self::HEIGHT;

        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 248, 250, 252));

        // 背景干扰线
        for ($index = 0; $index < 6; ++$index) {
            [$red, $green, $blue] = self::COLORS[array_rand(self::COLORS)];
            $color = imagecolorallocatealpha($canvas, $red, $green, $blue, random_int(70, 100));

            imageline(
                $canvas,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $color,
            );
        }

        // 字符：逐字渲染 → 放大 → 随机旋转 → 叠加
        $chars = str_split($code);
        $step = (int) floor(($width - 24) / max(1, count($chars)));

        foreach ($chars as $index => $char) {
            $glyph = $this->glyph($char);

            if ($glyph === false) {
                continue;
            }

            $glyphWidth = imagesx($glyph);
            $glyphHeight = imagesy($glyph);

            $left = 12 + $index * $step + (int) ((22 - $glyphWidth) / 2);
            $top = random_int(4, 12) + (int) ((40 - $glyphHeight) / 2);

            imagecopy($canvas, $glyph, max(0, $left), max(0, $top), 0, 0, $glyphWidth, $glyphHeight);
            imagedestroy($glyph);
        }

        // 噪点
        for ($index = 0; $index < 140; ++$index) {
            [$red, $green, $blue] = self::COLORS[array_rand(self::COLORS)];
            $color = imagecolorallocatealpha($canvas, $red, $green, $blue, random_int(40, 90));

            imagesetpixel($canvas, random_int(0, $width - 1), random_int(0, $height - 1), $color);
        }

        ob_start();
        imagepng($canvas);
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        return 'data:image/png;base64,'.base64_encode($binary);
    }

    /**
     * 渲染单个字符：内置位图字体 → 放大 → 随机旋转，返回带透明通道的小图。
     */
    protected function glyph(string $char): \GdImage|false
    {
        $small = imagecreatetruecolor(12, 20);
        $transparent = imagecolorallocatealpha($small, 0, 0, 0, 127);
        imagefill($small, 0, 0, $transparent);
        imagesavealpha($small, true);

        [$red, $green, $blue] = self::COLORS[array_rand(self::COLORS)];
        imagestring($small, 5, 1, 2, $char, imagecolorallocate($small, $red, $green, $blue));

        // 放大到 22×38，避免内置字体太小
        $big = imagecreatetruecolor(22, 38);
        $transparentBig = imagecolorallocatealpha($big, 0, 0, 0, 127);
        imagefill($big, 0, 0, $transparentBig);
        imagesavealpha($big, true);
        imagecopyresized($big, $small, 0, 0, 0, 0, 22, 38, 12, 20);
        imagedestroy($small);

        $rotated = imagerotate($big, random_int(-20, 20), $transparentBig);
        imagedestroy($big);

        if ($rotated === false) {
            return false;
        }

        imagesavealpha($rotated, true);

        return $rotated;
    }
}
