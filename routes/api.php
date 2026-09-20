<?php

use App\Http\Controllers\Api\Tools\ChineseConverterController;
use App\Http\Controllers\Api\Tools\IpController;
use App\Http\Controllers\Api\Tools\PinyinController;
use App\Http\Controllers\Api\Tools\RmbController;
use App\Http\Controllers\Api\Tools\VideoCaptchaController;
use App\Http\Controllers\Api\Tools\VideoController;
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
    Route::get('video/captcha', VideoCaptchaController::class)->name('api.tools.video.captcha');
    Route::post('video', VideoController::class)->name('api.tools.video');
});
