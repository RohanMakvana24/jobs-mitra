<?php

use App\Http\Controllers\Api\V1\Admin\ExtractionController;
use Illuminate\Support\Facades\Route;

Route::prefix('extraction')->group(function () {
    Route::get('/', [ExtractionController::class, 'index']);
    Route::post('/queue', [ExtractionController::class, 'store'])->middleware('throttle:12,1,extraction-admin');
});
