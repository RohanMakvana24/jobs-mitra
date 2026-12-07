<?php

use App\Http\Controllers\Api\V1\Admin\BlogController;
use Illuminate\Support\Facades\Route;

Route::prefix('blogs')->middleware('admin.permission:content.edit')->group(function () {
    Route::get('/', [BlogController::class, 'index']);
    Route::get('/options', [BlogController::class, 'options']);
    Route::get('/{id}/history', [BlogController::class, 'history'])->whereNumber('id');
    Route::middleware('throttle:30,1,editorial-changes')->group(function () {
        Route::post('/', [BlogController::class, 'store']);
        Route::post('/{id}/revisions', [BlogController::class, 'revise'])->whereNumber('id');
        Route::post('/taxonomy/{type}', [BlogController::class, 'taxonomy'])->whereIn('type', ['categories', 'tags']);
        Route::post('/{id}/publication', [BlogController::class, 'act'])->whereNumber('id')->middleware('admin.permission:content.publish');
    });
});
