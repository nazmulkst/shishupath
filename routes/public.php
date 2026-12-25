<?php

use App\Http\Controllers\Public\AudioController;
use App\Http\Controllers\Public\CatalogController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/privacy', 'public.privacy')->name('privacy');

Route::get('/audio/{sha256}.mp3', AudioController::class)
    ->where('sha256', '[0-9a-f]{64}')
    ->name('audio');

Route::prefix('class-{level}/{subject}')
    ->whereNumber('level')
    ->where(['subject' => '[a-z]+'])
    ->controller(CatalogController::class)
    ->group(function (): void {
        Route::get('/', 'course')->name('course');
        Route::get('/{chapter}', 'chapter')->where('chapter', '[a-z0-9-]+')->name('chapter');
        // POST: the whole quiz, scored on the server and not stored.
        Route::match(['get', 'head', 'post'], '/{chapter}/quiz', 'quiz')->where('chapter', '[a-z0-9-]+')->name('quiz');
        // POST: a practice answer sent without the script (see PracticeState).
        Route::match(['get', 'head', 'post'], '/{chapter}/{lesson}', 'lesson')->where(['chapter' => '[a-z0-9-]+', 'lesson' => '[a-z0-9-]+'])->name('lesson');
    });
