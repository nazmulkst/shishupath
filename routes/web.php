<?php

// Pages that need a session go here. Children's public pages live in
// routes/public.php, which sets no cookies.

use App\Http\Controllers\Parents\AccountController;
use App\Http\Controllers\Parents\ChildProfileController;
use App\Http\Controllers\Parents\ChildProgressController;
use App\Http\Controllers\Parents\ConsentController;
use App\Http\Controllers\Parents\GoogleController;
use App\Http\Controllers\Parents\PasswordController;
use App\Http\Controllers\Parents\PasswordResetController;
use App\Http\Controllers\Parents\PhoneCodeController;
use App\Http\Controllers\Parents\PhoneSessionController;
use App\Http\Controllers\Parents\RegisterController;
use App\Http\Controllers\Parents\SessionController;
use App\Http\Controllers\Parents\VerifyEmailController;
use App\Http\Middleware\EnsureContactVerified;
use App\Http\Middleware\EnsureParent;
use App\Http\Middleware\NeverStore;
use App\Http\Middleware\StrictContentSecurityPolicy;
use Illuminate\Support\Facades\Route;

// Parents only. Staff sign in at /admin, which has the authenticator check.
Route::middleware([NeverStore::class, StrictContentSecurityPolicy::class])->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/register', [RegisterController::class, 'create'])->name('register');
        Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:parent-register');
        Route::get('/login', [SessionController::class, 'create'])->name('login');
        Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:parent-login');

        Route::get('/login/phone', [PhoneSessionController::class, 'create'])->name('login.phone');
        Route::post('/login/phone', [PhoneSessionController::class, 'store'])->middleware('throttle:parent-login');

        // A code by SMS: signs a parent in, or opens the account.
        Route::controller(PhoneCodeController::class)->group(function (): void {
            Route::get('/phone', 'create')->name('phone.create');
            Route::post('/phone', 'store')->middleware('throttle:parent-sms')->name('phone.send');
            Route::get('/phone/code', 'edit')->name('phone.code');
            Route::post('/phone/code', 'verify')->middleware('throttle:parent-code');
        });

        Route::get('/auth/google', [GoogleController::class, 'redirect'])->middleware('throttle:parent-google')->name('google.redirect');
        Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:parent-google')->name('google.callback');
    });

    // Also while signed in: a parent who joined with Google sets a password here.
    Route::controller(PasswordResetController::class)->group(function (): void {
        Route::get('/forgot-password', 'create')->name('password.request');
        Route::post('/forgot-password', 'store')->middleware('throttle:parent-mail')->name('password.email');
        Route::get('/reset-password/{token}', 'edit')->name('password.reset');
        Route::post('/reset-password', 'update')->middleware('throttle:parent-login')->name('password.update');
    });

    Route::middleware(['auth', 'auth.session', EnsureParent::class])->prefix('parent')->group(function (): void {
        Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

        Route::controller(VerifyEmailController::class)->group(function (): void {
            Route::get('/verify-email', 'notice')->name('verification.notice');
            Route::post('/verify-email', 'send')->middleware('throttle:parent-mail')->name('verification.send');
            Route::get('/verify-email/{id}/{hash}', 'verify')->middleware('signed:relative')->name('verification.verify');
        });

        // Deleting the account never waits for a confirmed address.
        Route::get('/delete', [AccountController::class, 'confirmDestroy'])->name('parent.delete');
        Route::delete('/', [AccountController::class, 'destroy'])->middleware('throttle:parent-confirm')->name('parent.destroy');

        Route::get('/password', [PasswordController::class, 'edit'])->name('parent.password');
        Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:parent-confirm');

        Route::middleware(EnsureContactVerified::class)->group(function (): void {
            Route::get('/', [AccountController::class, 'show'])->name('parent.home');

            Route::get('/consent', [ConsentController::class, 'show'])->name('parent.consent');
            Route::post('/consent', [ConsentController::class, 'store']);
            Route::delete('/consent', [ConsentController::class, 'destroy']);

            Route::controller(ChildProfileController::class)->prefix('children')->name('children.')->group(function (): void {
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::where(['child' => '[0-9]{1,18}'])->group(function (): void {
                    Route::get('/{child}/edit', 'edit')->name('edit');
                    Route::put('/{child}', 'update')->name('update');
                    Route::get('/{child}/delete', 'confirmDestroy')->name('delete');
                    Route::delete('/{child}', 'destroy')->name('destroy');
                });
            });

            Route::controller(ChildProgressController::class)->prefix('children/{child}')->name('children.')->scopeBindings()
                ->where(['child' => '[0-9]{1,18}', 'attempt' => '[0-9]{1,18}'])->group(function (): void {
                    Route::get('/progress', 'show')->name('progress');
                    Route::post('/progress', 'store')->middleware('throttle:parent-progress');
                    Route::get('/attempts/{attempt}', 'attempt')->name('attempt');
                });
        });
    });
});
