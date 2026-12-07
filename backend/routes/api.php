<?php

use App\Http\Controllers\Api\V1\Admin\BlogController;
use App\Http\Controllers\Api\V1\Admin\ExamResourceController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\JobActivityController;
use App\Http\Controllers\Api\V1\PublicDiscoveryController;
use App\Http\Controllers\Api\V1\RecruitmentReadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', [HealthController::class, 'health']);
    Route::get('/exam-resources', [ExamResourceController::class, 'publicIndex'])->middleware('throttle:60,1');
    Route::get('/blogs', [BlogController::class, 'publicIndex'])->middleware('throttle:60,1');
    Route::get('/blogs/{slug}', [BlogController::class, 'publicShow'])->middleware('throttle:60,1');
    Route::get('/job-activity/trending', [JobActivityController::class, 'trending'])->middleware('throttle:60,1');
    Route::get('/job-activity/updates', [JobActivityController::class, 'latestUpdates'])->middleware('throttle:60,1');
    Route::post('/job-activity/{slug}/events', [JobActivityController::class, 'record'])->middleware('throttle:30,1,job-activity');
    Route::get('/recruitment-discovery/filters', [PublicDiscoveryController::class, 'filters'])->middleware('throttle:60,1');
    Route::get('/recruitment-discovery/slug/{slug}', [PublicDiscoveryController::class, 'recruitmentSlug'])
        ->where('slug', '[a-z0-9-]{1,160}')->middleware('throttle:600,1,recruitment-slug');
    Route::get('/recruitment-discovery/sitemap/{kind?}', [PublicDiscoveryController::class, 'sitemap'])
        ->whereIn('kind', ['jobs', 'blogs'])->middleware('throttle:60,1');
    Route::get('/ready', [HealthController::class, 'ready'])->middleware('throttle:30,1');
});

Route::prefix('v1/recruitments')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [RecruitmentReadController::class, 'index']);
    foreach (['latest', 'upcoming', 'closing-soon', 'archive/years'] as $view) {
        Route::get('/'.$view, [RecruitmentReadController::class, 'index'])->defaults('view', basename($view));
    }
    Route::get('/{slug}/updates', [RecruitmentReadController::class, 'updates']);
    Route::get('/{slug}', [RecruitmentReadController::class, 'show']);
});

require __DIR__.'/crawler-internal.php';
