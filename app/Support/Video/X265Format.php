<?php

namespace App\Support\Video;

use FFMpeg\Format\Video\X264;

/**
 * H.265 / HEVC 输出格式。
 *
 * php-ffmpeg 自带的 X264 把可用视频编码器写死为 libx264（构造函数会做白名单校验），
 * 这里放开白名单并默认使用 libx265，其余行为与 X264 一致。
 */
class X265Format extends X264
{
    public function __construct()
    {
        parent::__construct('aac', 'libx265');
    }

    /**
     * @return array<int, string>
     */
    public function getAvailableVideoCodecs()
    {
        return ['libx264', 'libx265'];
    }
}
