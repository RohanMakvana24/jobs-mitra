<?php

use App\Http\Controllers\Api\V1\Internal\ExtractionWorkerController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/internal/extraction')->middleware('throttle:120,1,extraction-worker')->group(function () {
    Route::post('/claim', [ExtractionWorkerController::class, 'claim']);
    Route::post('/tasks/{id}/complete', [ExtractionWorkerController::class, 'complete'])->whereNumber('id');
});
