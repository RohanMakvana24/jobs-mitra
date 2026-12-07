<?php

use App\Http\Controllers\Api\V1\Internal\CrawlerWorkerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/internal/crawler')->middleware('throttle:120,1,crawler-worker')->group(function () {
    Route::get('/config', [CrawlerWorkerController::class, 'configuration']);
    Route::post('/gpsc-recruitments', [CrawlerWorkerController::class, 'gpscRecruitments'])->middleware('throttle:4,1,gpsc-intake');
    Route::post('/smc-recruitments', [CrawlerWorkerController::class, 'smcRecruitments'])->middleware('throttle:4,1,smc-intake');
    Route::post('/claim', [CrawlerWorkerController::class, 'claim']);
    Route::post('/tasks/{id}/complete', [CrawlerWorkerController::class, 'complete'])->whereNumber('id');
});

require __DIR__.'/extraction-internal.php';
