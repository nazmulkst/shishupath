<?php

use App\Http\Controllers\Public\AudioController;
use App\Http\Controllers\Public\CatalogController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\OfflineController;
use App\Http\Middleware\PublicCacheHeaders;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::view('/privacy', 'public.privacy')->name('privacy');

// Installing on a phone and saved chapters (Phase 14). No file extension on
// the worker, so the server's long caching of .js files never applies to it.
Route::view('/offline', 'public.offline')->name('offline');
Route::get('/manifest.webmanifest', [OfflineController::class, 'manifest'])->name('offline.manifest');
Route::get('/service-worker', [OfflineController::class, 'worker'])
    ->withoutMiddleware(PublicCacheHeaders::class)
    ->name('offline.worker');
Route::get('/offline/class-{level}/{subject}/{chapter}', [OfflineController::class, 'chapter'])
    ->whereNumber('level')
    ->where(['subject' => '[a-z]+(?:-[a-z]+)*', 'chapter' => '[a-z0-9-]+'])
    ->name('offline.chapter');

Route::get('/audio/{sha256}.mp3', AudioController::class)
    ->where('sha256', '[0-9a-f]{64}')
    ->name('audio');

Route::prefix('class-{level}/{subject}')
    ->whereNumber('level')
    ->where(['subject' => '[a-z]+(?:-[a-z]+)*'])
    ->controller(CatalogController::class)
    ->group(function (): void {
        Route::get('/', 'course')->name('course');
        Route::get('/{chapter}', 'chapter')->where('chapter', '[a-z0-9-]+')->name('chapter');
        // POST: the whole quiz, scored on the server and not stored.
        Route::match(['get', 'head', 'post'], '/{chapter}/quiz', 'quiz')->where('chapter', '[a-z0-9-]+')->middleware('throttle:public-answers')->name('quiz');
        // POST: a practice answer sent without the script (see PracticeState).
        Route::match(['get', 'head', 'post'], '/{chapter}/{lesson}', 'lesson')->where(['chapter' => '[a-z0-9-]+', 'lesson' => '[a-z0-9-]+'])->middleware('throttle:public-answers')->name('lesson');
    });
