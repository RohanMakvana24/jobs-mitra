<?php

use App\Http\Controllers\Api\V1\Admin\VerificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('verification')->middleware('admin.permission:recruitments.verify')->group(function () {
    Route::get('/', [VerificationController::class, 'index']);
    Route::get('/organizations', [VerificationController::class, 'organizations']);
    Route::get('/{id}/matches', [VerificationController::class, 'matches'])->whereNumber('id');
    Route::post('/{id}/decision', [VerificationController::class, 'decide'])->whereNumber('id')
        ->middleware('throttle:20,1,verification-decisions');
});
