<?php

use App\Modules\Reports\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff', 'permission:reports.view'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportController::class, 'index'])->name('index');
    Route::get('/income-by-module', [ReportController::class, 'incomeByModule'])->name('income-by-module');
    Route::get('/outstanding-dues', [ReportController::class, 'outstandingDues'])->name('outstanding-dues');
    Route::get('/pharmacy-stock-expiry', [ReportController::class, 'pharmacyStockExpiry'])->name('pharmacy-stock-expiry');
    Route::get('/daily-collection-cashier', [ReportController::class, 'dailyCollectionByCashier'])->name('daily-collection-cashier');
    Route::get('/ipd-census', [ReportController::class, 'ipdCensus'])->name('ipd-census');
    Route::get('/appointment-opd-volume', [ReportController::class, 'appointmentOpdByDoctor'])->name('appointment-opd-volume');
});
