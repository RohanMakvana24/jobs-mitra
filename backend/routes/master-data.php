<?php

use App\Http\Controllers\Api\V1\Admin\MasterDataController;
use App\Http\Controllers\Api\V1\Admin\MasterDataCsvController;
use Illuminate\Support\Facades\Route;

Route::prefix('master-data')->middleware('admin.permission:master-data.view')->group(function () {
    Route::get('/', [MasterDataController::class, 'overview']);
    Route::get('/schema', [MasterDataController::class, 'schema']);
    Route::get('/{type}', [MasterDataController::class, 'index']);
    Route::get('/{type}/sample.csv', [MasterDataCsvController::class, 'sample'])->middleware('admin.permission:master-data.import');
    Route::get('/{type}/export.csv', [MasterDataCsvController::class, 'export'])->middleware('admin.permission:master-data.export');
    Route::post('/{type}/import/preview', [MasterDataCsvController::class, 'preview'])->middleware('admin.permission:master-data.import');
    Route::post('/{type}/import', [MasterDataCsvController::class, 'execute'])->middleware('admin.permission:master-data.import');
    Route::post('/{type}', [MasterDataController::class, 'store'])->middleware('admin.permission:master-data.create');
    Route::get('/{type}/{id}', [MasterDataController::class, 'show'])->whereNumber('id');
    Route::put('/{type}/{id}', [MasterDataController::class, 'update'])->whereNumber('id')->middleware('admin.permission:master-data.update');
    Route::patch('/{type}/{id}/status', [MasterDataController::class, 'status'])->whereNumber('id')->middleware('admin.permission:master-data.archive');
});
