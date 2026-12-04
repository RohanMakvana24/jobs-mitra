<?php

use App\Http\Controllers\Api\V1\Admin\RecruitmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('recruitments')->middleware('admin.permission:recruitments.view')->group(function () {
    Route::get('/', [RecruitmentController::class, 'index']);
    Route::post('/', [RecruitmentController::class, 'store'])->middleware('admin.permission:recruitments.create');
    Route::get('/{id}', [RecruitmentController::class, 'show']);
    Route::patch('/{id}', [RecruitmentController::class, 'update'])->middleware('admin.permission:recruitments.update');
    foreach (['submit-review', 'verify', 'approve', 'publish', 'unpublish', 'archive', 'change-slug'] as $action) {
        Route::post('/{id}/'.$action, [RecruitmentController::class, 'workflow'])
            ->defaults('action', $action)->middleware('admin.permission:recruitments.'.$action);
    }
    foreach (['posts', 'dates', 'updates', 'timeline', 'revisions'] as $section) {
        Route::get('/{id}/'.$section, [RecruitmentController::class, 'children'])->defaults('section', $section);
        if (in_array($section, ['posts', 'dates', 'updates'], true)) {
            Route::post('/{id}/'.$section, [RecruitmentController::class, 'addChild'])
                ->defaults('section', $section)->middleware('admin.permission:recruitments.'.$section.'.manage');
        }
    }
    Route::patch('/{id}/dates/{dateId}', [RecruitmentController::class, 'reviseDate'])
        ->whereNumber('dateId')->middleware('admin.permission:recruitments.dates.manage');
    Route::post('/{id}/updates/{updateId}/publish', [RecruitmentController::class, 'publishUpdate'])
        ->whereNumber('updateId')->middleware(['admin.permission:recruitments.verify', 'admin.permission:recruitments.publish']);
});
