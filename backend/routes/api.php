<?php

use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\RecruitmentReadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', [HealthController::class, 'health']);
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
