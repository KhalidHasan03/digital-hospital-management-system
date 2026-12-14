<?php

use App\Modules\Ipd\Http\Controllers\IpdAdmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('ipd')->name('ipd.')->group(function () {
    Route::get('admissions', [IpdAdmissionController::class, 'index'])->name('admissions.index')->middleware('permission:ipd.view');
    Route::get('admissions/create', [IpdAdmissionController::class, 'create'])->name('admissions.create')->middleware('permission:ipd.add');
    Route::post('admissions', [IpdAdmissionController::class, 'store'])->name('admissions.store')->middleware('permission:ipd.add');
    Route::get('admissions/{admission}', [IpdAdmissionController::class, 'show'])->name('admissions.show')->middleware('permission:ipd.view');
    Route::post('admissions/{admission}/transfer', [IpdAdmissionController::class, 'transfer'])->name('admissions.transfer')->middleware('permission:ipd.edit');
    Route::post('admissions/{admission}/discharge', [IpdAdmissionController::class, 'discharge'])->name('admissions.discharge')->middleware('permission:ipd.edit');
});
