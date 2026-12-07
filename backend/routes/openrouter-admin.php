<?php

use App\Http\Controllers\Api\V1\Admin\OpenRouterKeyController;
use Illuminate\Support\Facades\Route;

Route::prefix('openrouter/keys')->middleware('admin.permission:admin.settings')->group(function (): void {
    Route::get('/', [OpenRouterKeyController::class, 'index']);
    Route::post('/', [OpenRouterKeyController::class, 'store'])->middleware('throttle:15,1,openrouter-key-edit');
    Route::patch('/{id}', [OpenRouterKeyController::class, 'update'])->whereNumber('id')->middleware('throttle:15,1,openrouter-key-edit');
    Route::post('/{id}/test', [OpenRouterKeyController::class, 'test'])->whereNumber('id')->middleware('throttle:5,1,openrouter-key-test');
});
