<?php

/*
|--------------------------------------------------------------------------
| 和风天气（QWeather）
|--------------------------------------------------------------------------
|
| 前台「天气查询」工具的数据源。API Key 与 API Host 优先取后台
| 「网站配置 → 天气服务」里填的值，留空时回落到这里的 .env 配置，
| 这样既能随部署一次配好，也能让站长在后台随时更换。
|
| 关于 API Host：和风天气为每个开发者分配独立的 API Host（形如
| abcdefg.xy.qweatherapi.com），在控制台「设置 → API Host」里复制。
| 公共地址 devapi.qweather.com / api.qweather.com 对新账号会直接返回
| 403 Invalid Host，所以这里默认留空——没填就明确提示未配置，
| 而不是拿一个必然失败的地址去请求。早期账号仍可用公共地址时再显式填写。
|
| 认证只用 API Key（请求头 X-QW-Api-Key）：和风明确要求不要同时使用
| 多种认证方式，因此代码里不会把 key 放进 query，也不会带 JWT 头。
|
*/

return [
    // 关闭后接口直接返回「暂不可用」，可用于临时下线该工具
    'enabled' => (bool) env('QWEATHER_ENABLED', true),

    // 在控制台「项目管理」里创建的 API Key
    'key' => env('QWEATHER_KEY'),

    // 控制台「设置 → API Host」里分配的专属域名（形如 abcdefg.xy.qweatherapi.com）
    // 留空视为未配置；早于 2026 年的老账号仍可用公共地址时，显式填 devapi.qweather.com
    'host' => env('QWEATHER_HOST'),

    // 默认城市（城市名或 LocationID）：国内访客优先按 IP 归属地定位，境外 IP 不自动查询，这里作为兜底
    'default_location' => env('QWEATHER_DEFAULT_LOCATION', '临沂'),

    // 总超时与连接超时（秒）
    'timeout' => max(3, min(30, (int) env('QWEATHER_TIMEOUT', 10))),
    'connect_timeout' => max(2, min(15, (int) env('QWEATHER_CONNECT_TIMEOUT', 5))),

    // 上游数据约 10 分钟更新一次，同一城市在这个时间内直接用本地缓存：
    // 既省配额、又快（官方也建议缓存自己的数据）
    'cache_ttl' => max(60, min(3600, (int) env('QWEATHER_CACHE_TTL', 600))),

    // 逐天预报天数与逐小时预报小时数（对应和风的 3d / 24h 接口）
    'days' => 3,
    'hours' => 24,

    /*
    |----------------------------------------------------------------------
    | 按 IP 限流（实现见 App\Services\WeatherGuard）
    |----------------------------------------------------------------------
    |
    | 三个维度互相配合：
    |  - cooldown：两次查询之间的最小间隔，挡连点；
    |  - per_minute：每分钟次数，挡高频刷接口；
    |  - per_day：每天真正请求和风天气的次数，保护上游配额——
    |    命中下面 cache_ttl 缓存的重复查询不计数，所以「来回看同一个城市」不会被扣。
    |
    */
    'limits' => [
        'cooldown' => max(0, (int) env('QWEATHER_COOLDOWN', 1)),
        'per_minute' => max(0, (int) env('QWEATHER_PER_MINUTE', 12)),
        'per_day' => max(0, (int) env('QWEATHER_PER_DAY', 20)),
    ],
];
