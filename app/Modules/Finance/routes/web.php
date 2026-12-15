<?php

use App\Modules\Finance\Http\Controllers\ExpenseController;
use App\Modules\Finance\Http\Controllers\IncomeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('finance')->name('finance.')->group(function () {
    Route::get('income', [IncomeController::class, 'index'])->name('income.index')->middleware('permission:finance.view');
    Route::post('income', [IncomeController::class, 'store'])->name('income.store')->middleware('permission:finance.add');
    Route::post('income-heads', [IncomeController::class, 'storeHead'])->name('income-heads.store')->middleware('permission:finance.add');

    Route::get('expense', [ExpenseController::class, 'index'])->name('expense.index')->middleware('permission:finance.view');
    Route::post('expense', [ExpenseController::class, 'store'])->name('expense.store')->middleware('permission:finance.add');
    Route::post('expense-heads', [ExpenseController::class, 'storeHead'])->name('expense-heads.store')->middleware('permission:finance.add');
});
