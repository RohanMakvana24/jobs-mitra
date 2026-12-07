<?php

use App\Http\Controllers\Api\V1\Admin\ExamResourceController;
use Illuminate\Support\Facades\Route;

Route::prefix('exam-resources')->middleware('admin.permission:recruitments.view')->group(function () {
    Route::get('/', [ExamResourceController::class, 'index']);
    Route::get('/options', [ExamResourceController::class, 'options']);
    Route::get('/{publicId}/history', [ExamResourceController::class, 'history'])->whereUlid('publicId');
    Route::middleware(['admin.permission:recruitments.update', 'throttle:20,1,exam-resources'])->group(function () {
        Route::post('/', [ExamResourceController::class, 'store']);
        Route::post('/stages', [ExamResourceController::class, 'addStage']);
        Route::post('/{publicId}/revisions', [ExamResourceController::class, 'revise'])->whereUlid('publicId');
    });
    Route::post('/{publicId}/publish', [ExamResourceController::class, 'publish'])->whereUlid('publicId')
        ->middleware(['admin.permission:recruitments.verify', 'admin.permission:recruitments.publish']);
    Route::post('/{publicId}/archive', [ExamResourceController::class, 'archive'])->whereUlid('publicId')
        ->middleware('admin.permission:recruitments.archive');
});
