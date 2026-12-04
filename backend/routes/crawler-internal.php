<?php

use App\Http\Controllers\Api\V1\Internal\CrawlerWorkerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/internal/crawler')->middleware('throttle:120,1,crawler-worker')->group(function () {
    Route::get('/config', [CrawlerWorkerController::class, 'configuration']);
    Route::post('/claim', [CrawlerWorkerController::class, 'claim']);
    Route::post('/tasks/{id}/complete', [CrawlerWorkerController::class, 'complete'])->whereNumber('id');
});
