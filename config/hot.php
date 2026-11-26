<?php

use App\Services\Hot\Sources\BaiduHotSource;
use App\Services\Hot\Sources\BilibiliHotSource;
use App\Services\Hot\Sources\CnblogsHotSource;
use App\Services\Hot\Sources\CsdnHotSource;
use App\Services\Hot\Sources\DoubanGroupHotSource;
use App\Services\Hot\Sources\DouyinHotSource;
use App\Services\Hot\Sources\HuxiuHotSource;
use App\Services\Hot\Sources\IfengNewsHotSource;
use App\Services\Hot\Sources\InfoQHotSource;
use App\Services\Hot\Sources\JuejinHotSource;
use App\Services\Hot\Sources\KuaishouHotSource;
use App\Services\Hot\Sources\NeteaseNewsHotSource;
use App\Services\Hot\Sources\SegmentFaultHotSource;
use App\Services\Hot\Sources\SinaNewsHotSource;
use App\Services\Hot\Sources\SspaiHotSource;
use App\Services\Hot\Sources\TencentNewsHotSource;
use App\Services\Hot\Sources\ThePaperHotSource;
use App\Services\Hot\Sources\TiebaHotSource;
use App\Services\Hot\Sources\ToutiaoHotSource;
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
        'segmentfault' => SegmentFaultHotSource::class,
        'cnblogs' => CnblogsHotSource::class,
        'csdn' => CsdnHotSource::class,

        // 新闻类门户热榜
        'toutiao' => ToutiaoHotSource::class,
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

    // 请求尝试次数（含首次）：1 表示失败不重试。
    // 采集是每 20 分钟一轮的常驻任务，失败一次等下一轮即可，
    // 重试只会在风控/断网时成倍放大请求量。
    'retry' => (int) env('HOT_FETCH_RETRY', 1),

    // 平台默认刷新间隔（分钟）：距上次成功采集不足该时间的平台直接跳过。
    // 定时任务仍是每 20 分钟触发，但只有「到点」的平台才真的发请求。
    'interval' => (int) env('HOT_FETCH_INTERVAL', 20),

    // 按平台覆盖刷新间隔（分钟），未列出的平台用上面的默认值。
    // 热点变化快的保持 20 分钟；新闻门户跳一轮（40 分钟）；文章类半天到一天一次就够。
    'intervals' => [
        // 社交 / 热搜类：变化以分钟计
        'baidu' => 20,
        'weibo' => 20,
        'douyin' => 20,
        'kuaishou' => 20,
        'tieba' => 20,
        'zhihu' => 20,
        'bilibili' => 20,

        // 新闻门户热榜：更新比社交平台慢一档
        'toutiao' => 20,
        'tencent' => 40,
        'netease' => 40,
        'sina' => 40,
        'ifeng' => 40,
        'thepaper' => 40,

        // 技术 / 资讯文章类：一天更新几次，没必要每轮都抓
        'juejin' => 60,
        'sspai' => 60,
        'huxiu' => 60,
        'infoq' => 60,
        'douban' => 120,
        'segmentfault' => 180,
        'cnblogs' => 180,
        'csdn' => 60,
    ],

    // 单次采集的总时间预算（秒）。超过后不再开始新的平台，剩下的留到下一轮。
    // 没有这个上限时，某个平台卡住会让整轮采集拖到下一次定时触发之后，
    // 进程越叠越多，最后把内存吃满（表现为“每隔一段时间整台机器挂掉”）。
    'time_budget' => (int) env('HOT_FETCH_BUDGET', 240),

    // 采集进程的内存上限：CLI 默认不限制，解析异常时会把整机内存吃光
    'memory_limit' => (string) env('HOT_FETCH_MEMORY', '256M'),

    // 单次 HTTP 响应体积上限（字节），超限则中止解析，减轻异常页面造成的内存压力
    'max_response_bytes' => (int) env('HOT_FETCH_MAX_BYTES', 8_388_608),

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

    // 思否最新文章列表（Next.js 页面，解析 __NEXT_DATA__）
    'segmentfault' => [
        'api' => env('HOT_SEGMENTFAULT_API', 'https://segmentfault.com/blogs/newest'),
    ],

    // 博客园最新文章订阅（Atom，固定 20 条）
    'cnblogs' => [
        'api' => env('HOT_CNBLOGS_API', 'https://feed.cnblogs.com/blog/sitehome/rss'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 写库策略
    |--------------------------------------------------------------------------
    */

    // 抓取成功后，删除本轮未出现的旧条目（让榜单与平台保持一致）
    'remove_missing' => env('HOT_REMOVE_MISSING', true),

    // 前台「刷新榜单」：同一 IP 对同一平台的最小间隔（秒）
    'manual_refresh_cooldown' => (int) env('HOT_MANUAL_REFRESH_COOLDOWN', 120),

    // 前台点「刷新」：默认同步等待结果（与自动采集分离）
    'manual_refresh_queue' => filter_var(env('HOT_MANUAL_REFRESH_QUEUE', false), FILTER_VALIDATE_BOOLEAN),

    // 定时 hot:fetch / 非 dry-run 的 CLI 采集：默认入队（需 queue:work）
    'fetch_queue' => filter_var(env('HOT_FETCH_QUEUE', true), FILTER_VALIDATE_BOOLEAN),
];
