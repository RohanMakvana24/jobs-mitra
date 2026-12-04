<?php

use App\Http\Controllers\Api\V1\Admin\AccountController;
use App\Http\Controllers\Api\V1\Admin\AuditController;
use App\Http\Controllers\Api\V1\Admin\RoleController;
use App\Http\Controllers\Api\V1\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

foreach (['students', 'administrators'] as $type) {
    Route::prefix($type)->middleware('admin.permission:admin.'.$type)->group(function () use ($type) {
        Route::get('/', [AccountController::class, 'index'])->defaults('accountType', $type);
        Route::get('/{id}', [AccountController::class, 'show'])->whereNumber('id')->defaults('accountType', $type);
        Route::patch('/{id}/status', [AccountController::class, 'status'])->whereNumber('id')->defaults('accountType', $type)
            ->middleware('throttle:15,1,admin-account-status');

        if ($type === 'administrators') {
            Route::get('/assignable-roles', [AccountController::class, 'roleOptions']);
            Route::post('/', [AccountController::class, 'invite'])->middleware('throttle:5,1,admin-invitation');
            Route::post('/{id}/invitation', [AccountController::class, 'resendInvitation'])->whereNumber('id')
                ->middleware('throttle:5,1,admin-invitation');
            Route::put('/{id}/roles', [AccountController::class, 'updateRoles'])->whereNumber('id')
                ->middleware('throttle:15,1,admin-role-assignment');
        }
    });
}

Route::middleware('admin.permission:admin.roles')->group(function () {
    Route::get('/roles', [RoleController::class, 'index']);
    Route::get('/roles/{id}', [RoleController::class, 'show'])->whereNumber('id');
    Route::get('/permissions', [RoleController::class, 'permissions']);
    Route::middleware('throttle:15,1,admin-role-edit')->group(function () {
        Route::post('/roles', [RoleController::class, 'store']);
        Route::put('/roles/{id}', [RoleController::class, 'update'])->whereNumber('id');
        Route::put('/roles/{id}/permissions', [RoleController::class, 'updatePermissions'])->whereNumber('id');
    });
});

Route::middleware('admin.permission:admin.audit')->group(function () {
    Route::get('/audit-logs', [AuditController::class, 'index']);
    Route::get('/audit-logs/{id}', [AuditController::class, 'show'])->whereNumber('id');
});

Route::middleware('admin.permission:admin.settings')->group(function () {
    Route::get('/settings', [SettingsController::class, 'show']);
    Route::patch('/settings', [SettingsController::class, 'update'])->middleware('throttle:15,1,admin-settings-edit');
});

Route::get('/search', [AccountController::class, 'search'])->middleware('throttle:30,1,admin-search');
