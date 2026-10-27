<?php

/*
|--------------------------------------------------------------------------
| m3u8 下载器
|--------------------------------------------------------------------------
|
| 浏览器直接拉取 m3u8 / ts 会被跨域拦截，所以由本站做一次「受控代理」：
| 1. 只允许 http / https，且解析出的 IP 不能是内网、回环、链路本地等保留地址；
| 2. 每一跳重定向都会重新校验，最多跟随 max_redirects 次；
| 3. 播放列表与密钥只读取上限内的字节数，分片按流转发，不整体载入内存；
| 4. 代理地址带 HMAC 签名与有效期，避免被当作开放转发使用。
|
*/

return [
    // 关闭后接口直接返回「暂不可用」，可用于临时下线该工具
    'enabled' => (bool) env('TOOL_M3U8_ENABLED', true),

    // 抓取播放列表 / 密钥的总超时与连接超时（秒）
    'timeout' => max(3, min(60, (int) env('TOOL_M3U8_TIMEOUT', 20))),
    'connect_timeout' => max(2, min(30, (int) env('TOOL_M3U8_CONNECT_TIMEOUT', 5))),

    // 播放列表最多读取多少字节（默认 4 MB，长视频的 m3u8 也能覆盖）
    'max_playlist_bytes' => max(64 * 1024, (int) env('TOOL_M3U8_MAX_PLAYLIST_KB', 4096) * 1024),

    // 单个播放列表最多接受的分片数，防止被超大列表拖死
    'max_segments' => max(10, min(20000, (int) env('TOOL_M3U8_MAX_SEGMENTS', 5000))),

    // 最多跟随的重定向次数（每一跳都会重新做内网校验）
    'max_redirects' => max(0, min(10, (int) env('TOOL_M3U8_MAX_REDIRECTS', 5))),

    // 允许访问的端口，留空表示不限（内网地址始终禁止）
    'allowed_ports' => array_values(array_filter(array_map(
        'intval',
        explode(',', (string) env('TOOL_M3U8_PORTS', '80,443')),
    ))),

    // 代理地址（播放列表 / 分片 / 密钥）的签名有效期（秒）
    'sign_ttl' => max(300, (int) env('TOOL_M3U8_SIGN_TTL', 21600)),

    // 分片转发的连接 / 总超时（秒）与低速断流阈值
    'segment_timeout' => max(15, min(300, (int) env('TOOL_M3U8_SEGMENT_TIMEOUT', 120))),
    'segment_low_speed_limit' => max(0, (int) env('TOOL_M3U8_SEGMENT_LOW_SPEED', 1024)),
    'segment_low_speed_time' => max(5, min(120, (int) env('TOOL_M3U8_SEGMENT_LOW_SPEED_TIME', 30))),

    // 代理请求使用的 UA（部分站点的播放列表会按 UA 分流）
    'user_agent' => (string) env(
        'TOOL_M3U8_UA',
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
    ),
];
