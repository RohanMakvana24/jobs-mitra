<?php

use App\Http\Controllers\Api\V1\Admin\CrawlInspectorController;
use Illuminate\Support\Facades\Route;

Route::prefix('crawler')->middleware('admin.permission:sources.view')->group(function () {
    Route::get('/overview', [CrawlInspectorController::class, 'overview']);
    Route::get('/runs', [CrawlInspectorController::class, 'runs']);
    Route::get('/runs/{run}', [CrawlInspectorController::class, 'run'])->whereNumber('run');
    Route::get('/tasks', [CrawlInspectorController::class, 'tasks']);
    Route::get('/errors', [CrawlInspectorController::class, 'errors']);
});
