<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 前台「PDF 工具」
    |--------------------------------------------------------------------------
    |
    | 合并 / 拆分 / 水印由 FPDI + TCPDF 完成，加密（AES）由 TCPDF 完成，
    | 图片与文本转 PDF 由 TCPDF 生成。全部为纯 PHP，不依赖 qpdf / Ghostscript 等外部命令。
    | 处理结果只写到临时目录，下载完成后立即删除。
    |
    */

    // 单个文件上限（KB）。实际还受 php.ini 的 upload_max_filesize / post_max_size 限制
    'max_kb' => (int) env('PDF_TOOLS_MAX_KB', 20480),

    // 单次提交的文件数量上限（合并、图片转 PDF）
    'max_files' => (int) env('PDF_TOOLS_MAX_FILES', 20),

    // 单次处理的页数上限（合并累加计算）
    'max_pages' => (int) env('PDF_TOOLS_MAX_PAGES', 500),

    // 处理期间放宽的内存与超时（内存上限只放宽、不降低；留空则不修改）
    'memory_limit' => env('PDF_TOOLS_MEMORY_LIMIT', '512M'),
    'time_limit' => (int) env('PDF_TOOLS_TIME_LIMIT', 300),

    // 文字水印 / 文本转 PDF 用的字体（留空自动探测下方候选列表，优先 .ttf）
    'font' => env('PDF_TOOLS_FONT'),
    'font_candidates' => [
        'C:\Windows\Fonts\simhei.ttf',
        'C:\Windows\Fonts\simkai.ttf',
        'C:\Windows\Fonts\simfang.ttf',
        'C:\Windows\Fonts\arial.ttf',
        '/usr/share/fonts/truetype/wqy/wqy-zenhei.ttf',
        '/usr/share/fonts/truetype/wqy/wqy-microhei.ttc',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        '/usr/share/fonts/opentype/noto/NotoSansCJK-Regular.ttc',
        '/System/Library/Fonts/PingFang.ttc',
    ],

    // 加密强度：2 = AES-128，3 = AES-256（推荐）
    'encryption_modes' => [
        3 => 'AES-256（推荐）',
        2 => 'AES-128',
    ],

    // 临时目录里超过该秒数的残留文件会在下次处理时清理（下载后会立即删除）
    'temp_ttl' => (int) env('PDF_TOOLS_TEMP_TTL', 1800),

];
