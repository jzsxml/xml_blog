<?php

use App\Http\Controllers\Api\Tools\ChineseConverterController;
use App\Http\Controllers\Api\Tools\FeedbackCaptchaController;
use App\Http\Controllers\Api\Tools\FeedbackController;
use App\Http\Controllers\Api\Tools\IdCardController;
use App\Http\Controllers\Api\Tools\ImageController;
use App\Http\Controllers\Api\Tools\IndexCheckController;
use App\Http\Controllers\Api\Tools\IpController;
use App\Http\Controllers\Api\Tools\M3u8Controller;
use App\Http\Controllers\Api\Tools\MusicPlayController;
use App\Http\Controllers\Api\Tools\MusicSearchController;
use App\Http\Controllers\Api\Tools\MusicStreamController;
use App\Http\Controllers\Api\Tools\PdfController;
use App\Http\Controllers\Api\Tools\PhoneController;
use App\Http\Controllers\Api\Tools\PinyinController;
use App\Http\Controllers\Api\Tools\RecordController;
use App\Http\Controllers\Api\Tools\RmbController;
use App\Http\Controllers\Api\Tools\ShortVideoController;
use App\Http\Controllers\Api\Tools\ShortVideoImagesController;
use App\Http\Controllers\Api\Tools\ShortVideoStreamController;
use App\Http\Controllers\Api\Tools\BilibiliVideoStreamController;
use App\Http\Controllers\Api\Tools\VideoCaptchaController;
use App\Http\Controllers\Api\Tools\VideoController;
use App\Http\Controllers\Api\Tools\VideoTaskController;
use App\Http\Controllers\Api\Tools\VideoToolController;
use App\Http\Controllers\Api\Tools\VideoUploadController;
use App\Http\Controllers\Api\Tools\VipVideoController;
use App\Http\Controllers\Api\Tools\WeatherController;
use App\Http\Controllers\Api\Tools\WebFetchController;
use App\Http\Controllers\Api\Tools\WechatArticleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 在线工具接口
|--------------------------------------------------------------------------
|
| 这些接口供 /tools 下的工具页面调用，也可以被其他应用直接复用。
| 统一使用 POST + JSON，返回结构见各控制器。
|
*/

Route::prefix('tools')->middleware('throttle:60,1')->group(function () {
    Route::post('pinyin', PinyinController::class)->name('api.tools.pinyin');
    Route::post('chinese-convert', ChineseConverterController::class)->name('api.tools.chinese');
    Route::post('rmb', RmbController::class)->name('api.tools.rmb');
    Route::post('ip', IpController::class)->name('api.tools.ip');
    // 身份证解析：离线区划表计算，返回结果与记录都只保留脱敏号码
    Route::post('id-card', IdCardController::class)->name('api.tools.id-card');
    // 手机号归属地：离线号段库查询，按前 7 位号段匹配
    Route::post('phone', PhoneController::class)->name('api.tools.phone');
    // 天气查询：走和风天气，需要有 API Key（后台「天气服务」或 .env）
    Route::post('weather', WeatherController::class)->name('api.tools.weather');

    // 工具使用记录：按访问者 IP 返回 / 清空，供前台「最近解析 / 最近查询」使用
    Route::get('records', [RecordController::class, 'index'])->name('api.tools.records');
    Route::delete('records', [RecordController::class, 'destroy'])->name('api.tools.records.clear');
    // 视频类解析（B 站 / 短视频）共用同一套配额与验证码
    Route::get('video/captcha', VideoCaptchaController::class)->name('api.tools.video.captcha');
    Route::post('video', VideoController::class)->name('api.tools.video');
    Route::get('video/task/{task}', VideoTaskController::class)
        ->middleware('throttle:60,1')
        ->name('api.tools.video.task');
    Route::post('short-video', ShortVideoController::class)->name('api.tools.short-video');
    Route::get('short-video/task/{task}', VideoTaskController::class)
        ->middleware('throttle:60,1')
        ->name('api.tools.short-video.task');

    // m3u8 解析：一次只抓一个播放列表，配额收紧到 10 次/分
    Route::post('m3u8/parse', [M3u8Controller::class, 'parse'])
        ->middleware('throttle:10,1')
        ->name('api.tools.m3u8.parse');
    // 图集打包下载：服务端抓取平台图片打 zip，单次最多 20 张，配额收紧
    Route::post('short-video/images', ShortVideoImagesController::class)
        ->middleware('throttle:6,1')
        ->name('api.tools.short-video.images');

    // VIP 视频解析：仅做接口拼接与记录，不代理解析，因此不需要验证码
    Route::post('vip-video', VipVideoController::class)->name('api.tools.vip-video');

    // 图片处理：压缩优化 / 裁剪 / 水印，直接返回处理后的图片文件。
    // 单请求 memory_limit 可到 512M，小内存机器上两三个并发就能把 PHP 撑爆，
    // 所以按 IP 把配额从默认 60 次/分收紧到 6 次/分。
    Route::post('image', ImageController::class)
        ->middleware('throttle:6,1')
        ->name('api.tools.image');

    // PDF 工具：合并 / 拆分 / 水印 / 加密 / 转 PDF（内存占用同图片工具，配额同样收紧）
    Route::post('pdf', PdfController::class)
        ->middleware('throttle:6,1')
        ->name('api.tools.pdf');

    // 视频处理：转码 / 截图 / 合并 / 水印 / 提取音频，CPU 与磁盘都不便宜，限 4 次/分
    Route::post('video-process', VideoToolController::class)
        ->middleware('throttle:4,1')
        ->name('api.tools.video-process');

    // 视频分片上传：start / chunk / finish / abort，合并后拿到 upload_token 交给上面的处理接口
    Route::post('video-process/upload', VideoUploadController::class)
        ->middleware('throttle:90,1')
        ->name('api.tools.video-process.upload');

    // 网页抓取：服务端代访（已做内网/保留地址拦截），配额收紧到 20 次/分钟
    Route::post('web-fetch', WebFetchController::class)
        ->middleware('throttle:20,1')
        ->name('api.tools.web-fetch');

    // 公众号文章转 Word：要抓页面、下载图片再生成 docx，CPU 与网络都不便宜，限 5 次/分
    Route::post('wechat-article', WechatArticleController::class)
        ->middleware('throttle:5,1')
        ->name('api.tools.wechat-article');

    // 网站收录查询：一次查询会并发抓四家搜索引擎的结果页，配额收紧到 10 次/分钟
    Route::post('index-check', IndexCheckController::class)
        ->middleware('throttle:10,1')
        ->name('api.tools.index-check');

    // 音乐搜索：搜索由本机的 Node 边车服务承担（见 config/tool_music.php）
    Route::post('music/search', MusicSearchController::class)->name('api.tools.music.search');
    Route::post('music/play', MusicPlayController::class)->name('api.tools.music.play');

    // 工具问题反馈：验证码必填，另有冷却 / 每分钟 / 每天三层限流
    Route::get('feedback/captcha', FeedbackCaptchaController::class)->name('api.tools.feedback.captcha');
    // 框架层只做粗暴兜底，真正的冷却 / 每分钟 / 每天限制在 ToolFeedbackGuard 里，
    // 它返回的提示更具体（带倒计时），所以这里的次数要留出空间，别抢在前面。
    Route::post('feedback', FeedbackController::class)
        ->middleware('throttle:10,1')
        ->name('api.tools.feedback');
});

// 预览代理：播放视频时浏览器会连续发起多次 Range 请求，单独设置较宽但仍有限的上限
Route::get('tools/short-video/stream', ShortVideoStreamController::class)
    ->middleware('throttle:120,1')
    ->name('api.tools.short-video.stream');

Route::get('tools/video/stream', BilibiliVideoStreamController::class)
    ->middleware('throttle:120,1')
    ->name('api.tools.video.stream');

/*
| m3u8 代理：一个视频几十上百个分片，配额必须比工具接口宽松，
| 因此都放在 tools 分组（60 次/分）之外单独限流，与上面的预览代理同思路。
*/
Route::get('tools/m3u8/playlist', [M3u8Controller::class, 'playlist'])
    ->middleware('throttle:120,1')
    ->name('api.tools.m3u8.playlist');

Route::get('tools/m3u8/key', [M3u8Controller::class, 'key'])
    ->middleware('throttle:60,1')
    ->name('api.tools.m3u8.key');

Route::get('tools/m3u8/segment', [M3u8Controller::class, 'segment'])
    ->middleware('throttle:600,1')
    ->name('api.tools.m3u8.segment');

// 试听代理：平台直链多为 http，交给站内转发才能避开混合内容；同样单独限流
Route::get('tools/music/stream', MusicStreamController::class)
    ->middleware('throttle:120,1')
    ->name('api.tools.music.stream');
