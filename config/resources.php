<?php

/*
|--------------------------------------------------------------------------
| 资源下载
|--------------------------------------------------------------------------
|
| 后台上传资源时按分片提交，单次请求只传一片，因此不受 php.ini 的
| upload_max_filesize / post_max_size 约束，整文件上限在合并时校验。
|
*/

return [
    // 单个资源文件上限（KB），默认 60 MB
    'max_kb' => max(1024, (int) env('RESOURCE_MAX_KB', 61440)),

    // 分片大小（KB）：需小于 php.ini 的 upload_max_filesize，默认 2 MB
    'chunk_kb' => max(256, min(8192, (int) env('RESOURCE_CHUNK_KB', 2048))),

    // 未完成的上传目录保留时间（秒），超时由下一次上传机会性清理
    'temp_ttl' => max(600, (int) env('RESOURCE_UPLOAD_TTL', 3600)),

    // 批量导入 PDF 电子书时的来源目录，缺省读 storage/app/imports/books
    'books_source' => (string) env('BOOKS_SOURCE_DIR', storage_path('app/imports/books')),
];
