<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Route names are the contract with the front end: they are published to Vue through
| App\Support\FrontendContext and used by resources/js/api.js and config/navigation.php.
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    // Pages: each Blade view mounts one Vue page component.
    Route::get('/', fn () => to_route('dashboard'));
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::view('/users', 'users.index')->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->whereNumber('user')->name('users.show');
    Route::view('/departments', 'departments.index')->name('departments.index');
    Route::view('/positions', 'positions.index')->name('positions.index');
    Route::view('/components', 'components')->name('components');

    Route::prefix('settings')->name('settings.')->group(function () {
        Route::view('/profile', 'settings.profile')->name('profile');
        Route::view('/security', 'settings.security')->name('security');
        Route::view('/security/devices', 'settings.devices')->name('devices');
    });

    // JSON API used by the Vue pages (session-authenticated, CSRF-protected).
    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'stats'])->name('dashboard');
        Route::get('/lookups', LookupController::class)->name('lookups');

        Route::delete('/users', [UserController::class, 'destroyMany'])->name('users.destroy-many');
        Route::apiResource('users', UserController::class)->except('show');
        Route::apiResource('departments', DepartmentController::class)->except('show');
        Route::apiResource('levels', LevelController::class)->except('show');
        Route::apiResource('positions', PositionController::class)->except('show');

        Route::controller(AccountController::class)->prefix('account')->name('account.')->group(function () {
            Route::put('/password', 'updatePassword')->name('password');
            Route::get('/sessions', 'sessions')->name('sessions.index');
            Route::delete('/sessions', 'destroyOtherSessions')->name('sessions.destroy-others');
            Route::delete('/sessions/{session}', 'destroySession')->name('sessions.destroy');
        });
    });
});
