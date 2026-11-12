<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 前台「视频处理」工具（基于 pbmedia/laravel-ffmpeg）
    |--------------------------------------------------------------------------
    |
    | 转码 / 截图 / 合并 / 水印 / 提取音频，全部由服务端调用 ffmpeg 完成。
    | 处理过程的中间文件放在 storage/app/private/video-tools 下，下载后立即删除。
    |
    */

    // ffmpeg / ffprobe 可执行文件（默认取 PATH 中的同名命令）
    'ffmpeg' => env('FFMPEG_BINARIES', 'ffmpeg'),
    'ffprobe' => env('FFPROBE_BINARIES', 'ffprobe'),

    // 单个上传文件上限（KB）。视频走分片上传，单次请求只传一片，
    // 因此不再受 php.ini 的 upload_max_filesize / post_max_size 拖累。
    'max_kb' => (int) env('VIDEO_TOOLS_MAX_KB', 102400),

    // 分片大小（KB）：单片越小越不容易撞上 php.ini 的上传限制，但片数会变多
    'chunk_kb' => (int) env('VIDEO_TOOLS_CHUNK_KB', 2048),

    // 单次提交的文件数量上限（合并）
    'max_files' => (int) env('VIDEO_TOOLS_MAX_FILES', 10),

    // 单个视频时长上限（秒），超出会提示先剪辑；避免长时间占用服务器
    'max_duration' => (int) env('VIDEO_TOOLS_MAX_DURATION', 1800),

    // 批量截图最多生成多少张
    'max_shots' => (int) env('VIDEO_TOOLS_MAX_SHOTS', 60),

    // 单个任务的 ffmpeg 超时（秒）与编码线程数（false 表示不指定）
    'timeout' => (int) env('VIDEO_TOOLS_TIMEOUT', 600),
    'threads' => env('VIDEO_TOOLS_THREADS', 4),

    // 文字水印（drawtext）字体：留空自动探测下方候选列表
    'font' => env('VIDEO_TOOLS_FONT'),
    'font_candidates' => [
        'C:\Windows\Fonts\msyh.ttc',
        'C:\Windows\Fonts\simhei.ttf',
        'C:\Windows\Fonts\arial.ttf',
        '/usr/share/fonts/truetype/wqy/wqy-zenhei.ttc',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc',
        '/System/Library/Fonts/PingFang.ttc',
    ],

    // 临时文件保留时间（秒）；正常下载后会立即删除，这里只是兜底清理
    'temp_ttl' => (int) env('VIDEO_TOOLS_TEMP_TTL', 1800),

    /*
    |--------------------------------------------------------------------------
    | 分片上传限流（按访客 IP）
    |--------------------------------------------------------------------------
    */
    'upload_limits' => [
        'starts_per_minute' => max(1, (int) env('VIDEO_UPLOAD_STARTS_PER_MINUTE', 3)),
        'starts_per_day' => max(1, (int) env('VIDEO_UPLOAD_STARTS_PER_DAY', 15)),
        'chunks_per_minute' => max(10, (int) env('VIDEO_UPLOAD_CHUNKS_PER_MINUTE', 180)),
        'active_per_ip' => max(1, (int) env('VIDEO_UPLOAD_ACTIVE_PER_IP', 2)),
    ],

];
