<?php

return [

    /*
    |--------------------------------------------------------------------------
    | 各平台 Cookie（可选，但能显著提高成功率）
    |--------------------------------------------------------------------------
    |
    | 抖音、快手、小红书对未登录请求经常返回风控或空数据，建议填入浏览器中的
    | Cookie（登录后在开发者工具 → Network → 请求头中复制完整 Cookie 值）。
    |
    */

    'cookies' => [
        'douyin' => env('SHORT_VIDEO_DOUYIN_COOKIE'),
        'kuaishou' => env('SHORT_VIDEO_KUAISHOU_COOKIE'),
        'xiaohongshu' => env('SHORT_VIDEO_XIAOHONGSHU_COOKIE'),
        'weibo' => env('SHORT_VIDEO_WEIBO_COOKIE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | 请求超时（秒）与结果缓存时间（秒）
    |--------------------------------------------------------------------------
    */

    'timeout' => (int) env('SHORT_VIDEO_TIMEOUT', 15),

    // 解析是否走队列（需 QUEUE_CONNECTION≠sync 且 queue:work/listen 在跑）
    'parse_queue' => filter_var(env('SHORT_VIDEO_PARSE_QUEUE', true), FILTER_VALIDATE_BOOLEAN),

    'cache_ttl' => (int) env('SHORT_VIDEO_CACHE_TTL', 600),

    /*
    |--------------------------------------------------------------------------
    | 预览代理
    |--------------------------------------------------------------------------
    |
    | 平台 CDN（实测抖音 douyinvod 系）会校验 Referer：带着第三方站点域名请求直接返回
    | 403，浏览器里的 <video> 因此无法播放。前端预览改为请求本站代理地址，由服务端以
    | 「不带 Referer」的请求头取流并转发，同时透传 Range 以支持拖动进度条。
    |
    | stream_hosts 是允许被代理的域名后缀白名单，避免代理被当成开放转发使用。
    |
    */

    'stream_ttl' => (int) env('SHORT_VIDEO_STREAM_TTL', 21600),

    /*
    |--------------------------------------------------------------------------
    | 微信视频号（weixin.qq.com/sph/）
    |--------------------------------------------------------------------------
    |
    | 视频号暂无法做稳定的自动去水印，识别到此类链接时提示访客联系博主微信。
    | 二维码优先读后台「网站配置 → 视频解析联系 → 联系微信二维码」；
    | 留空时使用 SHORT_VIDEO_CHANNELS_QR，再回落到打赏「微信收款码」或 public/images/wechat-contact-qr.png。
    |
    */

    'wechat_channels' => [
        'message' => env(
            'SHORT_VIDEO_CHANNELS_MESSAGE',
            '检测到微信视频号链接，暂不支持在线自动去水印，请添加博主微信并发送链接，人工协助处理。',
        ),
        'title' => env('SHORT_VIDEO_CHANNELS_CONTACT_TITLE', '扫码添加博主微信'),
        'detail' => env(
            'SHORT_VIDEO_CHANNELS_DETAIL',
            '长按或扫码识别下方二维码，把视频号分享链接发给博主即可。',
        ),
        'qr' => env('SHORT_VIDEO_CHANNELS_QR', '/images/wechat-contact-qr.png'),
        'wechat_id' => env('SHORT_VIDEO_CHANNELS_WECHAT_ID', ''),
        'modal_footer' => env(
            'SHORT_VIDEO_CHANNELS_MODAL_FOOTER',
            '请使用微信「扫一扫」识别二维码，把视频或分享链接发给博主，人工协助处理。',
        ),
        'success_title' => env('SHORT_VIDEO_PARSE_SUCCESS_TITLE', '解析成功'),
        'success_message' => env(
            'SHORT_VIDEO_PARSE_SUCCESS_MESSAGE',
            '解析已完成。如需大批量下载或批量去水印，请使用微信扫描下方二维码添加博主，人工协助处理。',
        ),
        'error_title' => env('SHORT_VIDEO_PARSE_ERROR_TITLE', '解析未成功'),
        'error_message' => env(
            'SHORT_VIDEO_PARSE_ERROR_MESSAGE',
            '在线解析未成功。如需大批量下载、批量去水印或人工代处理，请扫描下方微信二维码添加博主并发送链接。',
        ),
        'modal_auto_close' => max(0, (int) env('SHORT_VIDEO_MODAL_AUTO_CLOSE', 5)),
    ],

    'stream_hosts' => [
        // 抖音系
        'douyin.com', 'iesdouyin.com', 'douyinvod.com', 'douyinpic.com', 'douyinstatic.com',
        'snssdk.com', 'ixigua.com', 'pstatp.com', 'bytedance.com', 'byteimg.com', 'zjcdn.com',
        // 快手系
        'kuaishou.com', 'gifshow.com', 'chenzhongtech.com', 'kwimgs.com', 'yximgs.com',
        // 小红书
        'xiaohongshu.com', 'xhslink.com', 'xhscdn.com',
        // 微博
        'weibo.com', 'weibo.cn', 't.cn', 'sinaimg.cn', 'weibocdn.com', 'miaopai.com',
        // 今日头条 / 皮皮虾
        'toutiao.com', 'toutiaoimg.com', 'pipix.com', 'pipixia.com', 'hulushe.com', 'qcdntt.com',
    ],

];
