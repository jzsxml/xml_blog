<?php

namespace App\Support\Video;

use FFMpeg\Format\Video\WebM;

/**
 * WebM（VP9）输出格式。
 *
 * php-ffmpeg 的 WebM 默认是 VP8 + Vorbis，这里切到 VP9 + Opus；
 * 若服务器上的 ffmpeg 不带 libopus，构造时会退回 libvorbis。
 */
class Vp9Format extends WebM
{
    public function __construct()
    {
        parent::__construct('libvorbis', 'libvpx-vp9');
    }

    /**
     * @return array<int, string>
     */
    public function getAvailableAudioCodecs()
    {
        return ['libvorbis', 'libopus'];
    }
}
