<?php

use App\Modules\Lab\Http\Controllers\LabBillController;
use App\Modules\Lab\Http\Controllers\LabTestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    foreach (['pathology', 'radiology'] as $labType) {
        Route::prefix($labType)->name($labType.'.')->group(function () use ($labType) {
            $perm = $labType; // pathology.view etc
            Route::get('tests', [LabTestController::class, 'index'])->name('tests.index')->defaults('labType', $labType)->middleware("permission:{$perm}.view");
            Route::post('tests', [LabTestController::class, 'storeTest'])->name('tests.store')->defaults('labType', $labType)->middleware("permission:{$perm}.add");
            Route::post('categories', [LabTestController::class, 'storeCategory'])->name('categories.store')->defaults('labType', $labType)->middleware("permission:{$perm}.add");
            Route::post('tests/{test}/parameters', [LabTestController::class, 'storeParameter'])->name('tests.parameters.store')->defaults('labType', $labType)->middleware("permission:{$perm}.add");

            Route::get('bills', [LabBillController::class, 'index'])->name('bills.index')->defaults('labType', $labType)->middleware("permission:{$perm}.view");
            Route::get('bills/create', [LabBillController::class, 'create'])->name('bills.create')->defaults('labType', $labType)->middleware("permission:{$perm}.add");
            Route::post('bills', [LabBillController::class, 'store'])->name('bills.store')->defaults('labType', $labType)->middleware("permission:{$perm}.add");
            Route::get('bills/{labBill}', [LabBillController::class, 'show'])->name('bills.show')->defaults('labType', $labType)->middleware("permission:{$perm}.view");
            Route::post('bills/{labBill}/results', [LabBillController::class, 'storeResults'])->name('bills.results.store')->defaults('labType', $labType)->middleware("permission:{$perm}.edit");
            Route::get('bills/{labBill}/report.pdf', [LabBillController::class, 'reportPdf'])->name('bills.report.pdf')->defaults('labType', $labType)->middleware("permission:{$perm}.view");
        });
    }
});
