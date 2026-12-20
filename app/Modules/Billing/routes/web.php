<?php

use App\Modules\Billing\Http\Controllers\InvoiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('billing')->name('billing.')->group(function () {
    Route::get('/', [InvoiceController::class, 'hub'])->name('hub')->middleware('permission:billing.view');
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index')->middleware('permission:billing.view');
    Route::get('invoices/create', [InvoiceController::class, 'create'])->name('invoices.create')->middleware('permission:billing.add');
    Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store')->middleware('permission:billing.add');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show')->middleware('permission:billing.view');
    Route::post('invoices/{invoice}/payments', [InvoiceController::class, 'storePayment'])->name('invoices.payments.store')->middleware('permission:billing.add');
    Route::get('invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print')->middleware('permission:billing.view');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf')->middleware('permission:billing.view');
});
