<?php

use App\Modules\FrontOffice\Http\Controllers\ComplaintController;
use App\Modules\FrontOffice\Http\Controllers\PhoneCallLogController;
use App\Modules\FrontOffice\Http\Controllers\PostalController;
use App\Modules\FrontOffice\Http\Controllers\VisitorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('front-office')->name('front-office.')->group(function () {
    Route::get('visitors', [VisitorController::class, 'index'])->name('visitors.index')->middleware('permission:front-office.view');
    Route::get('visitors/create', [VisitorController::class, 'create'])->name('visitors.create')->middleware('permission:front-office.add');
    Route::post('visitors', [VisitorController::class, 'store'])->name('visitors.store')->middleware('permission:front-office.add');
    Route::patch('visitors/{visitor}/out', [VisitorController::class, 'markOut'])->name('visitors.out')->middleware('permission:front-office.edit');

    Route::get('phone-calls', [PhoneCallLogController::class, 'index'])->name('phone-calls.index')->middleware('permission:front-office.view');
    Route::post('phone-calls', [PhoneCallLogController::class, 'store'])->name('phone-calls.store')->middleware('permission:front-office.add');

    Route::get('postal', [PostalController::class, 'index'])->name('postal.index')->middleware('permission:front-office.view');
    Route::post('postal', [PostalController::class, 'store'])->name('postal.store')->middleware('permission:front-office.add');

    Route::get('complaints', [ComplaintController::class, 'index'])->name('complaints.index')->middleware('permission:front-office.view');
    Route::post('complaints', [ComplaintController::class, 'store'])->name('complaints.store')->middleware('permission:front-office.add');
    Route::patch('complaints/{complaint}', [ComplaintController::class, 'update'])->name('complaints.update')->middleware('permission:front-office.edit');
});
