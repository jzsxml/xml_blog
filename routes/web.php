<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlockController as AdminBlockController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\TagController as AdminTagController;
use App\Http\Controllers\Blog\CategoryController;
use App\Http\Controllers\Blog\PageController;
use App\Http\Controllers\Blog\PostController;
use App\Http\Controllers\Blog\TagController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 前台路由
|--------------------------------------------------------------------------
*/

Route::get('/', [PostController::class, 'index'])->name('home');
Route::get('/posts/{post:slug}', [PostController::class, 'show'])->name('posts.show');
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/tags/{tag:slug}', [TagController::class, 'show'])->name('tags.show');

// 单页：内容由后台「单页管理」维护
Route::get('/p/{page:slug}', [PageController::class, 'show'])->name('pages.show');
Route::get('/about', [PageController::class, 'about'])->name('about');

/*
|--------------------------------------------------------------------------
| 在线工具路由
|--------------------------------------------------------------------------
*/

Route::prefix('tools')->name('tools.')->group(function () {
    Route::view('/', 'tools.index')->name('index');
    Route::view('json', 'tools.json')->name('json');
    Route::view('qrcode', 'tools.qrcode')->name('qrcode');
    Route::view('code', 'tools.code')->name('code');
    Route::view('crypto', 'tools.crypto')->name('crypto');
    Route::view('text', 'tools.text')->name('text');
    Route::view('generate', 'tools.generate')->name('generate');
    Route::view('pinyin', 'tools.pinyin')->name('pinyin');
    Route::view('chinese', 'tools.chinese')->name('chinese');
    Route::view('rmb', 'tools.rmb')->name('rmb');
    Route::view('case', 'tools.case')->name('case');
    Route::view('markup', 'tools.markup')->name('markup');
    Route::view('ip', 'tools.ip')->name('ip');
});

/*
|--------------------------------------------------------------------------
| 后台路由
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');

    Route::middleware('auth')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::resource('posts', AdminPostController::class)->except('show');
        Route::resource('categories', AdminCategoryController::class)->except('show');
        Route::resource('pages', AdminPageController::class)->except('show');
        Route::resource('blocks', AdminBlockController::class)->except('show');
        Route::resource('tags', AdminTagController::class)->except('show');
    });
});
