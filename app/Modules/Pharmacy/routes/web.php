<?php

use App\Modules\Pharmacy\Http\Controllers\MedicineController;
use App\Modules\Pharmacy\Http\Controllers\MedicinePurchaseController;
use App\Modules\Pharmacy\Http\Controllers\PharmacyAlertController;
use App\Modules\Pharmacy\Http\Controllers\PharmacySaleController;
use App\Modules\Pharmacy\Http\Controllers\PharmacySaleReturnController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('pharmacy')->name('pharmacy.')->group(function () {
    Route::get('medicines', [MedicineController::class, 'index'])->name('medicines.index')->middleware('permission:pharmacy.view');
    Route::get('medicines/create', [MedicineController::class, 'create'])->name('medicines.create')->middleware('permission:pharmacy.add');
    Route::post('medicines', [MedicineController::class, 'store'])->name('medicines.store')->middleware('permission:pharmacy.add');
    Route::get('medicines/{medicine}', [MedicineController::class, 'show'])->name('medicines.show')->middleware('permission:pharmacy.view');
    Route::get('medicines/{medicine}/edit', [MedicineController::class, 'edit'])->name('medicines.edit')->middleware('permission:pharmacy.edit');
    Route::put('medicines/{medicine}', [MedicineController::class, 'update'])->name('medicines.update')->middleware('permission:pharmacy.edit');
    Route::post('medicines/{medicine}/batches', [MedicineController::class, 'storeBatch'])->name('medicines.batches.store')->middleware('permission:pharmacy.add');

    Route::get('purchases', [MedicinePurchaseController::class, 'index'])->name('purchases.index')->middleware('permission:pharmacy.view');
    Route::get('purchases/create', [MedicinePurchaseController::class, 'create'])->name('purchases.create')->middleware('permission:pharmacy.add');
    Route::post('purchases', [MedicinePurchaseController::class, 'store'])->name('purchases.store')->middleware('permission:pharmacy.add');
    Route::get('purchases/{purchase}', [MedicinePurchaseController::class, 'show'])->name('purchases.show')->middleware('permission:pharmacy.view');

    Route::get('sales', [PharmacySaleController::class, 'index'])->name('sales.index')->middleware('permission:pharmacy.view');
    Route::get('sales/create', [PharmacySaleController::class, 'create'])->name('sales.create')->middleware('permission:pharmacy.add');
    Route::post('sales', [PharmacySaleController::class, 'store'])->name('sales.store')->middleware('permission:pharmacy.add');
    Route::get('sales/{sale}', [PharmacySaleController::class, 'show'])->name('sales.show')->middleware('permission:pharmacy.view');
    Route::get('sales/{sale}/return', [PharmacySaleReturnController::class, 'create'])->name('sales.return.create')->middleware('permission:pharmacy.edit');
    Route::post('sales/{sale}/return', [PharmacySaleReturnController::class, 'store'])->name('sales.return.store')->middleware('permission:pharmacy.edit');

    Route::get('alerts', [PharmacyAlertController::class, 'index'])->name('alerts.index')->middleware('permission:pharmacy.view');
    Route::get('prescriptions/{prescription}/items', [PharmacySaleController::class, 'prescriptionItems'])->name('prescriptions.items')->middleware('permission:pharmacy.view');
});
