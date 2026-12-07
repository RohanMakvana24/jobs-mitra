<?php

use App\Http\Controllers\Api\V1\StudentDashboardController;
use App\Http\Controllers\Api\V1\StudentProfileController;
use App\Http\Middleware\EnforceAccountSessionVersion;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/student')->middleware(['auth:web', 'auth.session', EnforceAccountSessionVersion::class])->group(function () {
    Route::get('/profile', [StudentProfileController::class, 'show']);
    Route::get('/profile/options', [StudentProfileController::class, 'options']);
    Route::patch('/profile', [StudentProfileController::class, 'save'])->middleware('throttle:15,1,student-profile');
    Route::get('/eligibility/{slug}', [StudentProfileController::class, 'eligibility'])->middleware('throttle:40,1,student-eligibility');
    Route::get('/recommendations', [StudentProfileController::class, 'recommendations'])->middleware('throttle:40,1,student-recommendations');
    Route::get('/jobs/{kind}', [StudentDashboardController::class, 'jobs'])->whereIn('kind', ['saved', 'watchlist']);
    Route::get('/job/{slug}', [StudentDashboardController::class, 'jobState']);
    Route::patch('/job/{slug}', [StudentDashboardController::class, 'setJob'])->middleware('throttle:30,1,student-jobs');
    Route::get('/deadlines', [StudentDashboardController::class, 'deadlines']);
    Route::get('/exams', [StudentDashboardController::class, 'exams']);
    Route::get('/notifications', [StudentDashboardController::class, 'notifications']);
    Route::patch('/notifications/{id}/read', [StudentDashboardController::class, 'markRead'])->whereNumber('id');
    Route::get('/preferences', [StudentDashboardController::class, 'preferences']);
    Route::patch('/preferences', [StudentDashboardController::class, 'savePreferences'])->middleware('throttle:15,1,student-alert-preferences');
    Route::get('/applications', [StudentDashboardController::class, 'applications']);
    Route::put('/applications/{slug}', [StudentDashboardController::class, 'track'])->middleware('throttle:30,1,student-applications');
});
