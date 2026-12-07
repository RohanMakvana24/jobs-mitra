<?php

use App\Http\Controllers\Api\V1\Admin\DashboardController;
use App\Http\Controllers\Api\V1\Admin\SystemHealthController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\JobActivityController;
use App\Http\Middleware\EnforceAccountSessionVersion;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession as AuthenticateSanctumSession;

Route::prefix('api/v1/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,student-login');
    Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:5,1,admin-login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1,forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1,reset-password');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
        ->middleware(['signed', 'throttle:10,1'])->name('verification.verify');
    Route::middleware(['auth:web', 'auth.session', EnforceAccountSessionVersion::class])->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/permissions', [AuthController::class, 'permissions']);
        Route::put('/password', [AuthController::class, 'changePassword'])->middleware('throttle:5,1');
        Route::post('/logout-other-devices', [AuthController::class, 'logoutOtherDevices'])->middleware('throttle:5,1');
        Route::post('/logout-all', [AuthController::class, 'logoutAll'])->middleware('throttle:5,1');
        Route::get('/sessions', [AuthController::class, 'sessions']);
        Route::delete('/sessions/{session}', [AuthController::class, 'revokeSession'])->where('session', '[a-f0-9]{64}')->middleware('throttle:10,1');
        Route::post('/email/resend', [AuthController::class, 'resend'])->middleware('throttle:3,1');
    });
});

Route::prefix('api/v1/admin')
    ->middleware(['auth:sanctum', AuthenticateSanctumSession::class, EnforceAccountSessionVersion::class, 'admin.permission', 'throttle:90,1'])
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index']);
        Route::get('/dashboard/metrics', [DashboardController::class, 'metrics']);
        Route::get('/dashboard/activity', [DashboardController::class, 'activity']);
        Route::get('/dashboard/recruitment-analytics', [DashboardController::class, 'analytics']);
        Route::get('/system/health', SystemHealthController::class)->middleware('throttle:12,1');
        require __DIR__.'/admin-management.php';
        require __DIR__.'/master-data.php';
        require __DIR__.'/source-management.php';
        require __DIR__.'/admin-recruitment.php';
        require __DIR__.'/crawl-admin.php';
        require __DIR__.'/openrouter-admin.php';
        require __DIR__.'/extraction-admin.php';
        require __DIR__.'/verification-admin.php';
        require __DIR__.'/exam-resources-admin.php';
        require __DIR__.'/blog-admin.php';
        Route::get('/trending/settings', [JobActivityController::class, 'settings'])->middleware('admin.permission:admin.settings');
        Route::patch('/trending/settings', [JobActivityController::class, 'updateSettings'])
            ->middleware(['admin.permission:admin.settings', 'throttle:12,1,trending-settings']);
    });

Route::get('/', function () {
    return view('welcome');
});
require __DIR__.'/student-profile.php';
