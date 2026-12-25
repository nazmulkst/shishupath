<?php

use App\Http\Controllers\Public\CatalogController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::prefix('class-{level}/{subject}')
    ->whereNumber('level')
    ->where(['subject' => '[a-z]+'])
    ->controller(CatalogController::class)
    ->group(function (): void {
        Route::get('/', 'course')->name('course');
        Route::get('/{chapter}', 'chapter')->where('chapter', '[a-z0-9-]+')->name('chapter');
        Route::get('/{chapter}/{lesson}', 'lesson')->where(['chapter' => '[a-z0-9-]+', 'lesson' => '[a-z0-9-]+'])->name('lesson');
    });
