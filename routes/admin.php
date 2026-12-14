<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BlockController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EnquiryController;
use App\Http\Controllers\Admin\HistoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\TrustController;
use App\Http\Controllers\Admin\SheetsController;
use App\Http\Controllers\Admin\GhlController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SubscriberController;
use App\Http\Controllers\Admin\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(\App\Http\Middleware\AdminSecurity::class)->group(function () {
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::get('two-factor', [TwoFactorController::class, 'challenge'])->name('two-factor.challenge');
        Route::post('two-factor', [TwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('two-factor.verify');
    });

    Route::middleware('auth:admin')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');



        Route::middleware(\App\Http\Middleware\AdminRole::class.':admin')->group(function () {
            Route::get('history', [HistoryController::class, 'index'])->name('history.index');
            Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
            Route::get('enquiries/export', [EnquiryController::class, 'export'])->name('enquiries.export');
            Route::post('enquiries/bulk', [EnquiryController::class, 'bulk'])->name('enquiries.bulk');
            Route::get('enquiries/{enquiry}', [EnquiryController::class, 'show'])->name('enquiries.show');
            Route::put('enquiries/{enquiry}', [EnquiryController::class, 'update'])->name('enquiries.update');
            Route::post('enquiries/{enquiry}/sync', [EnquiryController::class, 'sync'])->name('enquiries.sync');
            Route::delete('enquiries/{enquiry}', [EnquiryController::class, 'destroy'])->name('enquiries.destroy');
            Route::get('subscribers', [SubscriberController::class, 'index'])->name('subscribers.index');
            Route::get('subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
            Route::post('subscribers/bulk', [SubscriberController::class, 'bulk'])->name('subscribers.bulk');
            Route::delete('subscribers/{subscriber}', [SubscriberController::class, 'destroy'])->name('subscribers.destroy');
            Route::get('trust', [TrustController::class, 'edit'])->name('trust.edit');
            Route::put('trust', [TrustController::class, 'update'])->name('trust.update');
            Route::get('ghl', [GhlController::class, 'edit'])->name('ghl.edit');
            Route::post('ghl/test', [GhlController::class, 'test'])->middleware('throttle:10,1')->name('ghl.test');
            Route::post('ghl/setup', [GhlController::class, 'setup'])->middleware('throttle:5,1')->name('ghl.setup');
            Route::get('sheets', [SheetsController::class, 'edit'])->name('sheets.edit');
            Route::post('sheets/test', [SheetsController::class, 'test'])->middleware('throttle:10,1')->name('sheets.test');
            Route::get('users', [UserController::class, 'index'])->name('users.index');
            Route::get('users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::get('users/{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('users.edit');
            Route::put('users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
            Route::delete('users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');
            Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        });

        Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
        Route::put('menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
        Route::post('menus/image', [MenuController::class, 'image'])->middleware('throttle:60,1')->name('menus.image');
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::get('two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
        Route::post('two-factor/enable', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
        Route::get('two-factor/codes', [TwoFactorController::class, 'codes'])->name('two-factor.codes');
        Route::post('two-factor/codes', [TwoFactorController::class, 'regenerate'])->name('two-factor.regenerate');
        Route::delete('two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
        Route::put('password', [SettingController::class, 'password'])->name('password.update');

        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
        Route::post('media/bulk', [MediaController::class, 'bulk'])->name('media.bulk');
        Route::put('media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::get('page-content/{urlPath}', [BlockController::class, 'edit'])->name('blocks.edit');
        Route::put('page-content/{urlPath}', [BlockController::class, 'update'])->name('blocks.update');

        Route::controller(ResourceController::class)->prefix('{resource}')->name('resource.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::put('order', 'order')->name('order');
            Route::post('bulk', 'bulk')->name('bulk');
            Route::post('preview/{id?}', 'preview')->whereNumber('id')->name('preview');
            Route::get('{id}/edit', 'edit')->whereNumber('id')->name('edit');
            Route::put('{id}', 'update')->whereNumber('id')->name('update');
            Route::post('{id}/toggle/{field}', 'toggle')->whereNumber('id')->name('toggle');
            Route::post('{id}/duplicate', 'duplicate')->whereNumber('id')->name('duplicate');
            Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
        });
    });
});
