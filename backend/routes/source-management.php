<?php

use App\Http\Controllers\Api\V1\Admin\CrawlInspectorController;
use App\Http\Controllers\Api\V1\Admin\SourceController;
use App\Http\Controllers\Api\V1\Admin\SourceDiagnosticsController;
use App\Http\Controllers\Api\V1\Admin\SourceDiscoveryController;
use Illuminate\Support\Facades\Route;

Route::get('/source-adapters', [SourceController::class, 'adapters'])->middleware('admin.permission:sources.view');

Route::prefix('sources')->group(function () {
    Route::get('/', [SourceController::class, 'index'])->middleware('admin.permission:sources.view');
    Route::get('/overview', [SourceController::class, 'overview'])->middleware('admin.permission:sources.view');
    Route::post('/', [SourceController::class, 'create'])->middleware('admin.permission:sources.create');
    Route::post('/validate', [SourceController::class, 'validateDraft'])->middleware('admin.permission:sources.validate');

    Route::prefix('{id}')->whereNumber('id')->group(function () {
        Route::get('/', [SourceController::class, 'show'])->middleware('admin.permission:sources.view');
        Route::put('/', [SourceController::class, 'update'])->middleware('admin.permission:sources.update');
        Route::post('/duplicate', [SourceController::class, 'duplicate'])
            ->middleware(['admin.permission:sources.view', 'admin.permission:sources.create']);
        Route::post('/validate-draft', [SourceController::class, 'validateDraft'])->middleware('admin.permission:sources.validate');
        Route::post('/validate', [SourceController::class, 'validateStored'])->middleware('admin.permission:sources.validate');
        Route::post('/test-connectivity', SourceDiagnosticsController::class)
            ->middleware(['admin.permission:sources.test', 'throttle:4,1,source-diagnostics']);
        Route::post('/pause', [SourceController::class, 'pause'])->middleware('admin.permission:sources.pause');
        Route::post('/disable', [SourceController::class, 'disable'])->middleware('admin.permission:sources.disable');
        Route::post('/activate', [SourceController::class, 'activate'])->middleware('admin.permission:sources.activate');
        Route::get('/endpoints', [SourceController::class, 'endpoints'])->middleware('admin.permission:sources.view');
        Route::post('/endpoints', [SourceController::class, 'addEndpoint'])->middleware('admin.permission:sources.configure');
        Route::put('/endpoints/{endpointId}', [SourceController::class, 'updateEndpoint'])->whereNumber('endpointId')
            ->middleware('admin.permission:sources.configure');
        Route::get('/permissions', [SourceController::class, 'permissions'])->middleware('admin.permission:sources.review-permissions');
        Route::post('/permission-review', [SourceController::class, 'review'])->middleware('admin.permission:sources.review-permissions');
        Route::get('/revisions', [SourceController::class, 'revisions'])->middleware('admin.permission:sources.view-history');
        Route::post('/restore-revision', [SourceController::class, 'restore'])->middleware('admin.permission:sources.restore-config');
        Route::get('/discoveries', [SourceDiscoveryController::class, 'index'])->middleware('admin.permission:sources.view');
        Route::post('/discoveries', [SourceDiscoveryController::class, 'store'])->middleware('admin.permission:sources.configure');
        Route::post('/crawl', [CrawlInspectorController::class, 'enqueue'])
            ->middleware(['admin.permission:sources.activate', 'throttle:6,1,manual-crawl']);
        Route::get('/crawl-history', [SourceController::class, 'runs'])->middleware('admin.permission:sources.view');
        Route::get('/errors', [SourceController::class, 'errors'])->middleware('admin.permission:sources.view');
        Route::get('/statistics', [SourceController::class, 'statistics'])->middleware('admin.permission:sources.view');
    });
});
