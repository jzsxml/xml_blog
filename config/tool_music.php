<?php

/*
|--------------------------------------------------------------------------
| 音乐搜索（在线工具 /tools/music）
|--------------------------------------------------------------------------
|
| 音乐平台的搜索与播放地址要计算各家的加密、签名与网关差异，这类逻辑版本变动频繁，
| 放在 PHP 里重新实现不划算，因此交给一个本机常驻的 Node 边车服务承担（见 music-service/）。
| 这里只配置「怎么连上它」以及「前台展示哪些平台」。
|
| 边车只监听回环地址、端口不对外暴露，两端靠 TOOL_MUSIC_TOKEN 互相校验：
| 边车的 music-service/.env（METING_TOKEN）与本站 .env（TOOL_MUSIC_TOKEN）必须一致。
|
| 部署见 README「音乐搜索（可选组件）」。
|
*/

return [
    // 关闭后工具页会显示「暂不可用」，可用于临时下线该工具
    'enabled' => (bool) env('TOOL_MUSIC_ENABLED', true),

    // 边车服务地址：必须是本机地址，边车自身也只监听回环
    'endpoint' => rtrim((string) env('TOOL_MUSIC_ENDPOINT', 'http://127.0.0.1:18765'), '/'),

    // 访问令牌：与 music-service/.env 里的 METING_TOKEN 填同一个值，留空则接口直接报错
    'token' => trim((string) env('TOOL_MUSIC_TOKEN', '')),

    // 单次请求超时（秒）；边车内部还会自己再叠一层上游超时
    'timeout' => max(3, min(30, (int) env('TOOL_MUSIC_TIMEOUT', 15))),
    'connect_timeout' => max(1, min(15, (int) env('TOOL_MUSIC_CONNECT_TIMEOUT', 3))),

    // 搜索结果缓存时长（秒）：同一关键词短时间内重复搜索走缓存，少打扰平台接口
    'cache_ttl' => max(0, (int) env('TOOL_MUSIC_CACHE_TTL', 300)),

    // 试听地址的期望码率与单个平台返回条数上限
    'bitrate' => max(0, min(999, (int) env('TOOL_MUSIC_BITRATE', 320))),
    'limit' => max(5, min(30, (int) env('TOOL_MUSIC_LIMIT', 20))),

    // 站内试听代理链接的有效期（秒）：默认 6 小时，覆盖一次完整的试听过程
    'stream_ttl' => max(300, (int) env('TOOL_MUSIC_STREAM_TTL', 21600)),

    /*
    |--------------------------------------------------------------------------
    | 前台展示的平台
    |--------------------------------------------------------------------------
    |
    | key 必须与边车支持的平台代码一致；数组顺序即前台展示顺序。
    |
    | playable 表示「是否提供站内试听」：
    |   - 实测只有免费曲目能拿到直链，付费 / 版权受限的曲子平台会明确回「需要付费」，
    |     此时前台会给出提示，属于预期行为而不是故障；
    |   - 网易云连付费曲目也能匿名取到完整直链，但站长选择了只做搜索展示以规避合规风险，
    |     确认要放开就把 playable 改成 true（后端已完整支持，改配置即可，无需改代码）。
    |
    | 另外两家（酷我、百度）的搜索接口实测已不再返回数据，故未接入。
    |
    | page 是「原曲页面」的地址模板：{id} 会替换成搜索结果里的歌曲标识，
    | 前台每首歌右侧的「原站」链接用它拼接。用模板而不是写死在代码里，
    | 是因为平台改版换域名时改这一行就行，不必动 PHP。
    |
    */
    'platforms' => [
        'kugou' => [
            'label' => '酷狗音乐',
            'playable' => true,
            'page' => 'https://www.kugou.com/song/#hash={id}',
        ],
        'tencent' => [
            'label' => 'QQ 音乐',
            'playable' => true,
            // 旧的 /n/ryqq/songDetail/ 会 302 到这里，直接用新地址省一跳
            'page' => 'https://y.qq.com/n/ryqq_v2/songDetail/{id}',
        ],
        'netease' => [
            'label' => '网易云音乐',
            'playable' => false,
            'page' => 'https://music.163.com/#/song?id={id}',
        ],
    ],
];
