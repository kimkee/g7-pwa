<?php

use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Plugins\Kimkee\Pwa\Http\Controllers\PwaController;

/*
|--------------------------------------------------------------------------
| PWA 앱 설정 플러그인 웹 라우트
|--------------------------------------------------------------------------
|
| 프리픽스: /plugins/kimkee-pwa (자동 적용) · 이름 접두: web.plugins.kimkee-pwa.
| 세션/쿠키/CSRF 미들웨어를 제외해 Set-Cookie 없는 정적·캐시 친화 응답으로 내려줍니다.
|
*/

$statelessMiddleware = [
    StartSession::class,
    ShareErrorsFromSession::class,
    AddQueuedCookiesToResponse::class,
    ValidateCsrfToken::class,
];

Route::withoutMiddleware($statelessMiddleware)->group(function () {
    Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('manifest');
    Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('sw');
    Route::get('/offline', [PwaController::class, 'offline'])->name('offline');
    Route::get('/offline.css', [PwaController::class, 'offlineCss'])->name('offline.css');
    Route::get('/icons/{name}.png', [PwaController::class, 'icon'])
        ->where('name', '180|192|512|maskable-512')
        ->name('icon');
});
