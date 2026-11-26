<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlockController as AdminBlockController;
use App\Http\Controllers\Admin\BookmarkController as AdminBookmarkController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HotItemController as AdminHotItemController;
use App\Http\Controllers\Admin\HotPlatformController as AdminHotPlatformController;
use App\Http\Controllers\Admin\MusicController as AdminMusicController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ResourceController as AdminResourceController;
use App\Http\Controllers\Admin\ResourceUploadController as AdminResourceUploadController;
use App\Http\Controllers\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Admin\ToolFeedbackController as AdminToolFeedbackController;
use App\Http\Controllers\Admin\ToolRecordController as AdminToolRecordController;
use App\Http\Controllers\Admin\VisitController as AdminVisitController;
use App\Http\Controllers\Blog\BookmarkController;
use App\Http\Controllers\Blog\CategoryController;
use App\Http\Controllers\Blog\HotController;
use App\Http\Controllers\Blog\MusicController;
use App\Http\Controllers\Blog\PageController;
use App\Http\Controllers\Blog\PostController;
use App\Http\Controllers\Blog\ResourceController;
use App\Http\Controllers\Blog\TagController;
use App\Http\Controllers\MusicAudioController;
use App\Http\Controllers\MusicCoverController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WebManifestController;
use App\Http\Controllers\SiteMediaController;
use App\Services\IpLookupService;
use App\Services\QWeatherService;
use App\Services\SiteIndexService;
use App\Services\WeatherGuard;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 前台路由
|--------------------------------------------------------------------------
*/

Route::get('/', [PostController::class, 'home'])->name('home');
Route::get('/articles', [PostController::class, 'index'])->name('posts.index');
Route::get('/posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/tags/{tag:slug}', [TagController::class, 'show'])->name('tags.show');

// 收录入口：sitemap 走路由而不是静态文件，域名换绑后不用手动改 XML。
// robots.txt 也由这里输出，Sitemap 行跟着 APP_URL 自动变。
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/feed', FeedController::class)->name('feed');
Route::get('/site.webmanifest', WebManifestController::class)->name('manifest');

Route::get('/robots.txt', function (): Response {
    $lines = [
        'User-agent: *',
        'Allow: /',
        // 走 config 而不是 env：config:cache 之后 env() 在运行时拿不到值
        'Disallow: /'.trim((string) config('app.admin_path'), '/'),
        'Disallow: /api/',
        'Disallow: /bookmarks/*/go',
        'Disallow: /resources/*/go',
        'Disallow: /download/',
        'Disallow: /music/player',
        'Disallow: /site-media',
        '',
        'Sitemap: '.url('/sitemap.xml'),
        '',
        '# 文章订阅',
        'Allow: /feed',
    ];

    return response(implode("\n", $lines)."\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('robots');

// 单页：内容由后台「单页管理」维护
Route::get('/p/{page:slug}', [PageController::class, 'show'])->name('pages.show');
Route::get('/about', [PageController::class, 'about'])->name('about');

// 资源下载：本地文件由后台「资源管理」上传，大文件可直接填写网盘地址
Route::get('/resources', [ResourceController::class, 'index'])->name('resources.index');
Route::get('/resources/{resource:slug}', [ResourceController::class, 'show'])->name('resources.show');
Route::get('/resources/{resource:slug}/go', [ResourceController::class, 'go'])->name('resources.go');
Route::get('/resources/{resource:slug}/preview', [ResourceController::class, 'preview'])->name('resources.preview');
Route::get('/download/{resource:slug}', [ResourceController::class, 'download'])->name('resources.download');

// 收藏夹：链接由后台「收藏夹管理」维护，可按标签筛选
Route::get('/bookmarks', [BookmarkController::class, 'index'])->name('bookmarks.index');
Route::get('/bookmarks/{bookmark}/go', [BookmarkController::class, 'go'])->name('bookmarks.go');

// 热榜：平台与条目由后台维护；定时 hot:fetch + 前台单平台刷新（可走队列）
Route::get('/hot', [HotController::class, 'index'])->name('hot.index');
Route::post('/hot/{hotPlatform:slug}/refresh', [HotController::class, 'refresh'])
    ->middleware('throttle:8,1')
    ->name('hot.refresh');
Route::get('/hot/{hotPlatform:slug}/refresh-status/{task}', [HotController::class, 'refreshStatus'])
    ->middleware('throttle:30,1')
    ->name('hot.refresh.status');
Route::get('/hot/{hotPlatform:slug}', [HotController::class, 'show'])->name('hot.show');

// 音乐盒：曲目由后台「音乐盒」上传，音频支持 Range 请求（可拖动进度条）
// 路由参数统一叫 music，控制器方法签名也用 MusicTrack $music，走隐式模型绑定。
// 注意：不要改用 Route::bind()——线上执行 route:cache 后 binders 不会被缓存，绑定会失效。
Route::get('/music', [MusicController::class, 'index'])->name('music.index');
// 播放器片段：首屏不渲染播放器，用户点播放时才来取这一段（按需加载）
Route::get('/music/player', [MusicController::class, 'player'])->name('music.player');
Route::get('/music/{music}/audio', MusicAudioController::class)->name('music.audio');
Route::get('/music/{music}/cover', MusicCoverController::class)->name('music.cover');
Route::get('/music/{music}/play', [MusicController::class, 'play'])->name('music.play');

// 网站配置上传的图片（LOGO、标签图标、打赏二维码）：从私有磁盘按需输出。
// 文件路径放在 query 里而不是 URL 路径中：宝塔 / Nginx 站点默认带一条
//   location ~ .*\.(gif|jpg|jpeg|png|bmp|swf)$ { expires 30d; }
// 这类静态直出规则，URL 以图片扩展名结尾时会被它拦下，Nginx 直接去 public/ 下找文件，
// 找不到就返回 404，请求根本进不到 PHP（本地 artisan serve 正常、线上不显示即此原因）。
Route::get('/site-media', SiteMediaController::class)->name('site.media');

/*
|--------------------------------------------------------------------------
| 在线工具路由
|--------------------------------------------------------------------------
*/

Route::prefix('tools')->name('tools.')->group(function () {
    Route::view('/', 'tools.index')->name('index');
    Route::view('json', 'tools.json')->name('json');
    Route::view('qrcode', 'tools.qrcode')->name('qrcode');
    Route::view('crypto', 'tools.crypto')->name('crypto');
    Route::view('text', 'tools.text')->name('text');
    Route::view('generate', 'tools.generate')->name('generate');
    Route::view('pinyin', 'tools.pinyin')->name('pinyin');
    Route::view('chinese', 'tools.chinese')->name('chinese');
    Route::view('punycode', 'tools.punycode')->name('punycode');
    Route::view('rmb', 'tools.rmb')->name('rmb');
    Route::view('markup', 'tools.markup')->name('markup');
    Route::view('ip', 'tools.ip')->name('ip');
    Route::view('id-card', 'tools.id-card')->name('id-card');
    Route::view('phone', 'tools.phone')->name('phone');

    // 网站收录查询：页面上的说明要用到缓存时长、引擎清单与本站域名，用闭包一并传进视图
    Route::get('index-check', fn (SiteIndexService $siteIndex) => view('tools.index-check', [
        'siteIndexStatus' => $siteIndex->status(),
    ]))->name('index-check');

    // 天气查询：页面要展示「配置状态 + 剩余查询次数 + 首屏查询的城市」，所以用闭包把这几项一并传进视图。
    // 首屏默认查询只对国内 IP 生效：按归属地定位（本地离线库，不请求第三方）后自动查询；
    // 境外 IP 不做定位也不自动查询（输入框留空等访客自己填），
    // 本机 / 内网 / 查不到归属地时退回后台配置的默认城市。
    Route::get('weather', function (QWeatherService $weather, WeatherGuard $guard, IpLookupService $ipLookup, Request $request) {
        $ip = (string) $request->ip();
        $status = $weather->status();
        $origin = $ipLookup->origin($ip);
        $start = $origin['foreign']
            ? null
            : ($origin['place'] ?? $status['default_location']);

        return view('tools.weather', [
            'weatherStatus' => $status,
            'weatherQuota' => $guard->quota($ip),
            'weatherStartLocation' => $start,
            'weatherLocated' => $origin['place'],
            'weatherForeign' => $origin['foreign'],
        ]);
    })->name('weather');

    Route::view('video', 'tools.video')->name('video');
    Route::view('short-video', 'tools.short-video')->name('short-video');
    Route::view('m3u8', 'tools.m3u8')->name('m3u8');
    Route::view('vip-video', 'tools.vip-video')->name('vip-video');
    Route::view('image', 'tools.image')->name('image');
    // 转 WebP / 转 ICO 已并入「图片处理」，旧地址保留 301 跳转
    Route::redirect('image-webp', '/tools/image', 301)->name('image-webp');
    Route::redirect('favicon', '/tools/image', 301)->name('favicon');
    Route::view('pdf', 'tools.pdf')->name('pdf');
    Route::view('wechat', 'tools.wechat')->name('wechat');
    Route::view('video-process', 'tools.video-process')->name('video-process');
    // NCM 转 MP3 已并入「视频处理」，旧地址保留 301 跳转
    Route::redirect('ncm', '/tools/video-process', 301)->name('ncm');
    // 音乐搜索：跨平台搜歌与试听，搜索与试听地址由本机 Node 边车提供（见 config/tool_music.php）
    Route::view('music', 'tools.music')->name('music');
    Route::view('calendar', 'tools.calendar')->name('calendar');

    // 扩展工具包（侧栏新增独立分组）
    Route::view('number', 'tools.number')->name('number');
    Route::view('random', 'tools.random')->name('random');
    Route::view('text-extra', 'tools.text-extra')->name('text-extra');
    Route::view('web-codec', 'tools.web-codec')->name('web-codec');
    Route::view('datetime', 'tools.datetime')->name('datetime');
    Route::view('crypto-extra', 'tools.crypto-extra')->name('crypto-extra');
    Route::view('format', 'tools.format')->name('format');
    Route::view('device', 'tools.device')->name('device');
    Route::view('web-fetch', 'tools.web-fetch')->name('web-fetch');
    Route::view('games', 'tools.games')->name('games');
    Route::view('maze', 'tools.maze')->name('maze');
    Route::view('sudoku', 'tools.sudoku')->name('sudoku');
    Route::view('copybook', 'tools.copybook')->name('copybook');
    Route::view('periodic-table', 'tools.periodic-table')->name('periodic-table');
    Route::view('math-drill', 'tools.math-drill')->name('math-drill');
    Route::view('color', 'tools.color')->name('color');
    Route::view('image-extract', 'tools.image-extract')->name('image-extract');
    // EXIF 查看已并入「图片处理」，旧地址保留 301 跳转
    Route::redirect('exif', '/tools/image', 301)->name('exif');
    // 裁剪 / 证件照 / 九宫格已并入「图片处理」，旧地址保留 301 跳转，避免外链与收藏失效
    Route::redirect('photo', '/tools/image', 301)->name('photo');
    Route::view('jwt', 'tools.jwt')->name('jwt');
    Route::view('scoreboard', 'tools.scoreboard')->name('scoreboard');
    Route::view('cheer-text', 'tools.cheer-text')->name('cheer-text');
});

/*
|--------------------------------------------------------------------------
| 后台路由
|--------------------------------------------------------------------------
*/

Route::prefix(config('app.admin_path'))->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    // 登录接口按 IP 限流，配合控制器内的「邮箱 + IP」失败计数，防止爆破与撞库
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');

    Route::middleware(['auth', 'admin.user'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        // 文章批量管理：必须声明在 resource 之前，否则 DELETE posts/{post} 会先把 posts/bulk 匹配掉
        Route::delete('posts/bulk', [AdminPostController::class, 'destroyMany'])->name('posts.bulk-destroy');
        Route::patch('posts/bulk/status', [AdminPostController::class, 'updateStatus'])->name('posts.bulk-status');

        Route::resource('posts', AdminPostController::class)->except('show');
        Route::resource('categories', AdminCategoryController::class)->except('show');
        Route::resource('pages', AdminPageController::class)->except('show');
        Route::resource('blocks', AdminBlockController::class)->except('show');
        // 标签批量管理：必须声明在 resource 之前，否则 DELETE tags/{tag} 会先把 tags/bulk 匹配掉
        Route::delete('tags/bulk', [AdminTagController::class, 'destroyMany'])->name('tags.bulk-destroy');

        Route::resource('tags', AdminTagController::class)->except('show');

        Route::get('resources/{resource}/download', [AdminResourceController::class, 'download'])->name('resources.download');
        // 资源批量管理：必须声明在 resource 之前，否则 DELETE resources/{resource} 会先把 resources/bulk 匹配掉
        Route::delete('resources/bulk', [AdminResourceController::class, 'destroyMany'])->name('resources.bulk-destroy');
        Route::patch('resources/bulk/status', [AdminResourceController::class, 'updateStatus'])->name('resources.bulk-status');

        // 资源文件分片上传：路径都在 resources/uploads*，必须声明在 resource 之前
        Route::middleware('throttle:90,1')->group(function () {
            Route::post('resources/uploads', [AdminResourceUploadController::class, 'store'])->name('resources.uploads.store');
            Route::post('resources/uploads/{upload}/chunks', [AdminResourceUploadController::class, 'chunk'])->name('resources.uploads.chunks');
            Route::post('resources/uploads/{upload}/complete', [AdminResourceUploadController::class, 'complete'])->name('resources.uploads.complete');
            Route::delete('resources/uploads/{upload}', [AdminResourceUploadController::class, 'destroy'])->name('resources.uploads.destroy');
        });

        Route::resource('resources', AdminResourceController::class)->except('show');

        // 收藏夹批量管理：必须声明在 resource 之前，否则 DELETE bookmarks/{bookmark} 会先把 bookmarks/bulk 匹配掉
        Route::delete('bookmarks/bulk', [AdminBookmarkController::class, 'destroyMany'])->name('bookmarks.bulk-destroy');
        Route::patch('bookmarks/bulk/status', [AdminBookmarkController::class, 'updateStatus'])->name('bookmarks.bulk-status');

        Route::resource('bookmarks', AdminBookmarkController::class)->except('show');

        // 访客记录：由 RecordVisit 中间件写入，后台只读并支持清空
        Route::get('visits/export', [AdminVisitController::class, 'export'])->name('visits.export');
        Route::get('visits', [AdminVisitController::class, 'index'])->name('visits.index');
        Route::delete('visits', [AdminVisitController::class, 'destroy'])
            ->middleware('throttle:10,1')
            ->name('visits.clear');

        // 工具记录：IP 查询 / B 站解析 / 短视频去水印的使用记录（含返回结果）
        Route::delete('tool-records', [AdminToolRecordController::class, 'clear'])->name('tool-records.clear');
        Route::get('tool-records/export', [AdminToolRecordController::class, 'export'])->name('tool-records.export');
        Route::get('tool-records', [AdminToolRecordController::class, 'index'])->name('tool-records.index');
        Route::delete('tool-records/{toolRecord}', [AdminToolRecordController::class, 'destroy'])->name('tool-records.destroy');

        // 问题反馈：前台各工具页提交的异常反馈，按工具 / 状态筛选
        Route::get('tool-feedbacks', [AdminToolFeedbackController::class, 'index'])->name('tool-feedbacks.index');
        Route::patch('tool-feedbacks/{feedback}', [AdminToolFeedbackController::class, 'update'])->name('tool-feedbacks.update');
        Route::delete('tool-feedbacks/{feedback}', [AdminToolFeedbackController::class, 'destroy'])->name('tool-feedbacks.destroy');

        // 热榜：平台与条目手动维护（采集功能后续接入）
        Route::resource('hot-platforms', AdminHotPlatformController::class)->except('show');
        Route::resource('hot-items', AdminHotItemController::class)->except('show');

        // 音乐盒批量管理：必须声明在 resource 之前，否则 DELETE music/{music} 会先把 music/bulk 匹配掉
        Route::delete('music/bulk', [AdminMusicController::class, 'destroyMany'])->name('music.bulk-destroy');
        Route::patch('music/bulk/status', [AdminMusicController::class, 'updateStatus'])->name('music.bulk-status');

        // 音乐盒：上传音频与封面，维护前台播放列表
        Route::resource('music', AdminMusicController::class)->except('show');

        // 网站配置：站点状态、SEO、页脚版权等基础信息
        Route::get('settings', [AdminSettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [AdminSettingController::class, 'update'])->name('settings.update');
    });
});
