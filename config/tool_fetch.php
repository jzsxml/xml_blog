<?php

/*
|--------------------------------------------------------------------------
| 网页抓取（网页源代码查看 / 模拟爬虫访问）
|--------------------------------------------------------------------------
|
| 该工具由服务端代访目标地址，因此在服务端做了限制，避免被当作内网探测或下载器：
| 1. 只允许 http / https，且解析后的 IP 不能是内网、回环、链路本地等保留地址；
| 2. 每一跳（含重定向）都会重新校验，最多跟随 max_redirects 次；
| 3. 只读取前 max_bytes 字节，超出部分丢弃并在页面提示已截断。
|
*/

return [
    // 关闭后接口直接返回「暂不可用」，可用于临时下线该工具
    'enabled' => (bool) env('TOOL_FETCH_ENABLED', true),

    // 单次抓取最多读取的字节数（默认 2 MB，避免大文件把内存吃满）
    'max_bytes' => max(16 * 1024, (int) env('TOOL_FETCH_MAX_KB', 2048) * 1024),

    // 总超时与连接超时（秒）
    'timeout' => max(3, min(60, (int) env('TOOL_FETCH_TIMEOUT', 15))),
    'connect_timeout' => max(2, min(30, (int) env('TOOL_FETCH_CONNECT_TIMEOUT', 5))),

    // 最多跟随的重定向次数
    'max_redirects' => max(0, min(10, (int) env('TOOL_FETCH_MAX_REDIRECTS', 5))),

    // 允许的端口，留空表示不限（内网地址始终禁止访问）
    'allowed_ports' => array_values(array_filter(array_map(
        'intval',
        explode(',', (string) env('TOOL_FETCH_PORTS', '80,443,8080,8443,8000,8888')),
    ))),
];
