<?php

use App\Modules\Patient\Http\Controllers\PatientController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    Route::get('patients', [PatientController::class, 'index'])->name('patients.index')->middleware('permission:patients.view');
    Route::get('patients/create', [PatientController::class, 'create'])->name('patients.create')->middleware('permission:patients.add');
    Route::post('patients', [PatientController::class, 'store'])->name('patients.store')->middleware('permission:patients.add');
    Route::get('patients/{patient}', [PatientController::class, 'show'])->name('patients.show')->middleware('permission:patients.view');
    Route::get('patients/{patient}/edit', [PatientController::class, 'edit'])->name('patients.edit')->middleware('permission:patients.edit');
    Route::put('patients/{patient}', [PatientController::class, 'update'])->name('patients.update')->middleware('permission:patients.edit');
    Route::delete('patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy')->middleware('permission:patients.delete');
    Route::patch('patients/{patient}/toggle-active', [PatientController::class, 'toggleActive'])->name('patients.toggle-active')->middleware('permission:patients.edit');
    Route::patch('patients/{patient}/mark-deceased', [PatientController::class, 'markDeceased'])->name('patients.mark-deceased')->middleware('permission:patients.edit');
    Route::get('patients/{patient}/id-card', [PatientController::class, 'idCard'])->name('patients.id-card')->middleware('permission:patients.view');
    Route::get('patients/{patient}/id-card/download', [PatientController::class, 'downloadIdCard'])->name('patients.id-card.download')->middleware('permission:patients.view');
    Route::post('patients/{patient}/branch-access', [PatientController::class, 'grantBranchAccess'])->name('patients.branch-access.grant')->middleware('permission:patients.edit');
    Route::post('patients/import', [PatientController::class, 'import'])->name('patients.import')->middleware('permission:patients.add');
});
