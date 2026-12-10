<?php

use App\Http\Controllers\ContentController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubscribeController;
use Illuminate\Support\Facades\Route;

Route::post('/enquiry', EnquiryController::class)->middleware('throttle:enquiries')->name('enquiry.store');
Route::post('/subscribe', SubscribeController::class)->middleware('throttle:enquiries')->name('subscribe');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);
// Not linked from the menus until its design is confirmed.
Route::view('/travel-butler', 'pages.butler', ['seo' => ['title' => 'Travel Butler | Go Rail Travel', 'noindex' => true]]);

require __DIR__.'/admin.php';

// Every other public URL is a row in url_paths.
Route::fallback(ContentController::class);
