<?php

use App\Modules\FrontOffice\Http\Controllers\VisitorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('front-office')->name('front-office.')->group(function () {
    Route::get('visitors', [VisitorController::class, 'index'])->name('visitors.index')->middleware('permission:front-office.view');
    Route::get('visitors/create', [VisitorController::class, 'create'])->name('visitors.create')->middleware('permission:front-office.add');
    Route::post('visitors', [VisitorController::class, 'store'])->name('visitors.store')->middleware('permission:front-office.add');
    Route::patch('visitors/{visitor}/out', [VisitorController::class, 'markOut'])->name('visitors.out')->middleware('permission:front-office.edit');
});
