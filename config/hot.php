<?php

use App\Services\Hot\Sources\BaiduHotSource;
use App\Services\Hot\Sources\BilibiliHotSource;
use App\Services\Hot\Sources\DoubanGroupHotSource;
use App\Services\Hot\Sources\DouyinHotSource;
use App\Services\Hot\Sources\HuxiuHotSource;
use App\Services\Hot\Sources\IfengNewsHotSource;
use App\Services\Hot\Sources\InfoQHotSource;
use App\Services\Hot\Sources\JuejinHotSource;
use App\Services\Hot\Sources\KuaishouHotSource;
use App\Services\Hot\Sources\NeteaseNewsHotSource;
use App\Services\Hot\Sources\SinaNewsHotSource;
use App\Services\Hot\Sources\SspaiHotSource;
use App\Services\Hot\Sources\TencentNewsHotSource;
use App\Services\Hot\Sources\ThePaperHotSource;
use App\Services\Hot\Sources\TiebaHotSource;
use App\Services\Hot\Sources\WeiboHotSource;
use App\Services\Hot\Sources\ZhihuHotSource;

return [
    /*
    |--------------------------------------------------------------------------
    | 采集驱动
    |--------------------------------------------------------------------------
    |
    | 平台 slug => 驱动类。后台「热榜管理」里平台的 slug 与这里对应即可自动采集；
    | 没配驱动的平台会被跳过（保留原有条目，不影响手工维护）。
    |
    */

    'drivers' => [
        'baidu' => BaiduHotSource::class,
        'tieba' => TiebaHotSource::class,
        'douban' => DoubanGroupHotSource::class,
        'douyin' => DouyinHotSource::class,
        'weibo' => WeiboHotSource::class,
        'bilibili' => BilibiliHotSource::class,
        'zhihu' => ZhihuHotSource::class,
        'kuaishou' => KuaishouHotSource::class,
        'sspai' => SspaiHotSource::class,
        'huxiu' => HuxiuHotSource::class,
        'juejin' => JuejinHotSource::class,

        // 新闻类门户热榜
        'tencent' => TencentNewsHotSource::class,
        'netease' => NeteaseNewsHotSource::class,
        'sina' => SinaNewsHotSource::class,
        'ifeng' => IfengNewsHotSource::class,

        // 技术 / 时政类
        'infoq' => InfoQHotSource::class,
        'thepaper' => ThePaperHotSource::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | 抓取参数
    |--------------------------------------------------------------------------
    */

    // 每个平台最多保留多少条
    'limit' => (int) env('HOT_FETCH_LIMIT', 50),

    // 单次请求超时（秒）
    'timeout' => (int) env('HOT_FETCH_TIMEOUT', 15),

    // 失败重试次数（含首次）
    'retry' => (int) env('HOT_FETCH_RETRY', 2),

    // 单次采集的总时间预算（秒）。超过后不再开始新的平台，剩下的留到下一轮。
    // 没有这个上限时，某个平台卡住会让整轮采集拖到下一次定时触发之后，
    // 进程越叠越多，最后把内存吃满（表现为“每隔一段时间整台机器挂掉”）。
    'time_budget' => (int) env('HOT_FETCH_BUDGET', 240),

    // 采集进程的内存上限：CLI 默认不限制，解析异常时会把整机内存吃光
    'memory_limit' => (string) env('HOT_FETCH_MEMORY', '256M'),

    /*
    |--------------------------------------------------------------------------
    | 需要登录态的平台的 Cookie
    |--------------------------------------------------------------------------
    |
    | 微博、B 站的热榜接口对匿名请求有风控（403 / -352），登录后把浏览器里
    | 对应站点的整段 Cookie 复制到 .env 即可采集；留空则跳过该平台，不会清空已有榜单。
    |
    */

    'cookies' => [
        'weibo' => env('HOT_COOKIE_WEIBO', ''),
        'bilibili' => env('HOT_COOKIE_BILIBILI', ''),
        'zhihu' => env('HOT_COOKIE_ZHIHU', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | 其它平台的采集地址（快手 / 少数派 / 虎嗅 / 掘金）
    |--------------------------------------------------------------------------
    |
    | 少数派、虎嗅、掘金用站内接口（默认值即可）；快手官方热榜有签名与验证码，
    | 需要自备聚合接口，留空则跳过该平台（不会清空已有榜单）。
    |
    */

    'kuaishou' => [
        'api' => env('HOT_KUAISHOU_API', ''),
    ],

    'sspai' => [
        'api' => env('HOT_SSPAI_API', 'https://sspai.com/api/v1/article/tag/page/get?limit=50&offset=0&tag=热门文章'),
    ],

    'huxiu' => [
        'api' => env('HOT_HUXIU_API', 'https://article-api.huxiu.com/web/article/articleList'),
    ],

    'juejin' => [
        'api' => env('HOT_JUEJIN_API', 'https://api.juejin.cn/recommend_api/v1/article/recommend_all_feed'),
        'sort_type' => (int) env('HOT_JUEJIN_SORT_TYPE', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | 写库策略
    |--------------------------------------------------------------------------
    */

    // 抓取成功后，删除本轮未出现的旧条目（让榜单与平台保持一致）
    'remove_missing' => env('HOT_REMOVE_MISSING', true),
];
