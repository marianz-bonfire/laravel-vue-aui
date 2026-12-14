<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\IssuePriorityController;
use App\Http\Controllers\IssueStatusController;
use App\Http\Controllers\LevelController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SpaceController;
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

    // Knowledge base: spaces hold a tree of pages.
    Route::view('/spaces', 'spaces.index')->name('spaces.index');
    Route::get('/spaces/{space:key}', [SpaceController::class, 'show'])->name('spaces.show');
    Route::get('/spaces/{space:key}/pages/{page}', [PageController::class, 'show'])->whereNumber('page')->scopeBindings()->name('pages.show');

    // Issue tracker: projects hold numbered issues (RN-8 = /projects/RN/issues/8).
    Route::view('/projects', 'projects.index')->name('projects.index');
    Route::get('/projects/{project:key}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('/projects/{project:key}/issues/{number}', [IssueController::class, 'show'])->whereNumber('number')->name('issues.show');

    // Admin settings: one shell, one section per route (sections listed in config/navigation.php "admin").
    Route::prefix('admin')->name('admin.')->group(function () {
        foreach (['statuses', 'priorities', 'projects', 'spaces'] as $section) {
            Route::view("/{$section}", 'admin.settings', ['section' => $section])->name($section);
        }
    });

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

        Route::apiResource('spaces', SpaceController::class)->except('show');
        Route::get('/spaces/{space:key}/tree', [SpaceController::class, 'tree'])->name('spaces.tree');
        Route::apiResource('pages', PageController::class)->only(['store', 'update', 'destroy']);
        Route::post('/pages/{page}/like', [PageController::class, 'like'])->name('pages.like');
        Route::delete('/pages/{page}/like', [PageController::class, 'unlike'])->name('pages.unlike');

        Route::apiResource('projects', ProjectController::class)->except('show');
        Route::apiResource('issues', IssueController::class)->except('show');
        Route::post('/issues/{issue}/watch', [IssueController::class, 'watch'])->name('issues.watch');
        Route::delete('/issues/{issue}/watch', [IssueController::class, 'unwatch'])->name('issues.unwatch');
        Route::apiResource('issue-statuses', IssueStatusController::class)->except('show')->parameters(['issue-statuses' => 'status']);
        Route::apiResource('issue-priorities', IssuePriorityController::class)->except('show')->parameters(['issue-priorities' => 'priority']);

        Route::apiResource('comments', CommentController::class)->only(['store', 'update', 'destroy']);

        Route::controller(AccountController::class)->prefix('account')->name('account.')->group(function () {
            Route::put('/password', 'updatePassword')->name('password');
            Route::get('/sessions', 'sessions')->name('sessions.index');
            Route::delete('/sessions', 'destroyOtherSessions')->name('sessions.destroy-others');
            Route::delete('/sessions/{session}', 'destroySession')->name('sessions.destroy');
        });
    });
});
