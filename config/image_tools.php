<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 前台「图片处理」工具
    |--------------------------------------------------------------------------
    |
    | 压缩优化由 intervention/image 重新编码完成（所有环境都生效）；
    | 若服务器安装了 spatie/image-optimizer 需要的命令行工具，会再跑一遍额外优化。
    | 处理结果只写到临时目录，下载完成后立即删除，不做长期保存。
    |
    */

    // 单张图片上传上限（KB）。同时受 php.ini 的 upload_max_filesize / post_max_size 限制
    'max_kb' => (int) env('IMAGE_TOOLS_MAX_KB', 10240),

    // 解码后允许的最大像素数（宽 × 高），用于拦截超大图导致的内存耗尽
    'max_pixels' => (int) env('IMAGE_TOOLS_MAX_PIXELS', 20000000),

    /*
    | 内存保护：解码前先按下面三个值估算「这张图能不能处理完」，
    | 超出预算时直接给出提示，避免 GD 分配位图时把 PHP 进程打挂（内存错误无法被 catch）。
    */
    // 处理期间尝试放宽到的内存上限（留空则不改动；只放宽、不降低）
    'memory_limit' => env('IMAGE_TOOLS_MEMORY_LIMIT', '512M'),
    // 预估内存 = 像素数 × 4 字节 × 该系数（解码后的位图之外还有处理过程的副本）
    'memory_factor' => (float) env('IMAGE_TOOLS_MEMORY_FACTOR', 2.5),
    // 预留给 PHP 与框架自身的内存（KB）
    'memory_reserve_kb' => (int) env('IMAGE_TOOLS_MEMORY_RESERVE_KB', 49152),

    // 输出质量的可选范围与默认值（仅对 jpg / webp / avif 生效）
    'quality' => [
        'min' => 20,
        'max' => 100,
        'default' => 82,
    ],

    // 文字水印字体：留空时自动探测下方候选列表里第一个存在的字体
    'font' => env('IMAGE_TOOLS_FONT'),
    'font_candidates' => [
        'C:\Windows\Fonts\msyh.ttc',
        'C:\Windows\Fonts\simhei.ttf',
        'C:\Windows\Fonts\simsun.ttc',
        'C:\Windows\Fonts\arial.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc',
        '/usr/share/fonts/truetype/wqy/wqy-zenhei.ttc',
        '/System/Library/Fonts/PingFang.ttc',
    ],

    /*
    | 可选优化器（spatie/image-optimizer 依赖外部命令行工具）。
    | 检测到哪个就启用哪个，全部缺失时只做 GD 重编码压缩。
    */
    'binaries' => ['jpegoptim', 'pngquant', 'optipng', 'cwebp', 'gifsicle', 'avifenc'],

    // 每个优化器允许运行的最长时间（秒）
    'optimizer_timeout' => (int) env('IMAGE_TOOLS_OPTIMIZER_TIMEOUT', 60),

    // 临时目录里超过该秒数的残留文件会在下次处理时清理（下载后会立即删除）
    'temp_ttl' => (int) env('IMAGE_TOOLS_TEMP_TTL', 1800),

];
