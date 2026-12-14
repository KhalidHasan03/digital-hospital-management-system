<?php

use App\Modules\Opd\Http\Controllers\OpdVisitController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    Route::get('opd/visits', [OpdVisitController::class, 'index'])->name('opd.visits.index')->middleware('permission:opd.view');
    Route::get('opd/visits/create', [OpdVisitController::class, 'create'])->name('opd.visits.create')->middleware('permission:opd.add');
    Route::post('opd/visits', [OpdVisitController::class, 'store'])->name('opd.visits.store')->middleware('permission:opd.add');
    Route::get('opd/visits/{visit}', [OpdVisitController::class, 'show'])->name('opd.visits.show')->middleware('permission:opd.view');
    Route::post('opd/visits/{visit}/checkups', [OpdVisitController::class, 'storeCheckup'])->name('opd.visits.checkups.store')->middleware('permission:opd.add');
    Route::post('opd/visits/{visit}/prescriptions', [OpdVisitController::class, 'storePrescription'])->name('opd.visits.prescriptions.store')->middleware('permission:opd.add');
    Route::get('opd/visits/{visit}/prescriptions/{prescription}/print', [OpdVisitController::class, 'printPrescription'])->name('opd.visits.prescriptions.print')->middleware('permission:opd.view');
    Route::get('opd/visits/{visit}/prescriptions/{prescription}/pdf', [OpdVisitController::class, 'prescriptionPdf'])->name('opd.visits.prescriptions.pdf')->middleware('permission:opd.view');
});
