<?php

use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1,register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1,student-login');
    Route::post('/admin/login', [AuthController::class, 'adminLogin'])->middleware('throttle:5,1,admin-login');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1,forgot-password');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1,reset-password');
    Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
        ->middleware(['signed', 'throttle:10,1'])->name('verification.verify');
    Route::middleware(['auth:web', 'auth.session'])->group(function () {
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

Route::get('/', function () {
    return view('welcome');
});
