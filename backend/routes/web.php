<?php

use App\Http\Controllers\Operator\ComplaintController;
use App\Http\Controllers\Operator\DashboardController;
use App\Http\Controllers\Operator\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Root
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('operator.dashboard')
        : redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Operator Panel
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->prefix('operator')
    ->name('operator.')
    ->group(function () {

        // 🔥 DASHBOARD
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');

        // 🔥 COMPLAINTS
        Route::controller(ComplaintController::class)
            ->prefix('complaints')
            ->name('complaints.')
            ->group(function () {

                Route::get('/', 'index')->name('index');
                Route::get('/{complaint}', 'show')->name('show');

                Route::post('/{complaint}/reply', 'reply')->name('reply');
                Route::post('/{complaint}/take', 'take')->name('take');
                Route::post('/{complaint}/reject', 'reject')->name('reject');
                Route::post('/{complaint}/close', 'close')->name('close');
            });

        // 🔥 USERS
        Route::controller(UserController::class)
            ->prefix('users')
            ->name('users.')
            ->group(function () {

                Route::get('/', 'index')->name('index');
                Route::get('/{user}', 'show')->name('show');
            });

    });

/*
|--------------------------------------------------------------------------
| Auth
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';
