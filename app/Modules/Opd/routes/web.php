<?php

use App\Modules\Opd\Http\Controllers\OpdVisitController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    Route::get('opd/visits', [OpdVisitController::class, 'index'])->name('opd.visits.index')->middleware('permission:opd.view');
    Route::get('opd/visits/create', [OpdVisitController::class, 'create'])->name('opd.visits.create')->middleware('permission:opd.add');
    Route::post('opd/visits', [OpdVisitController::class, 'store'])->name('opd.visits.store')->middleware('permission:opd.add');
    Route::get('opd/visits/{visit}', [OpdVisitController::class, 'show'])->name('opd.visits.show')->middleware('permission:opd.view');
});
