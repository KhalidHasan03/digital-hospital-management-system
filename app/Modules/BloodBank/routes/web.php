<?php

use App\Modules\BloodBank\Http\Controllers\BloodDonorController;
use App\Modules\BloodBank\Http\Controllers\BloodIssueController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'permission:blood-bank.view'])->prefix('blood-bank')->name('blood-bank.')->group(function () {
    Route::get('/', [BloodIssueController::class, 'index'])->name('index');
    Route::get('/issues/create', [BloodIssueController::class, 'create'])->name('issues.create')->middleware('permission:blood-bank.add');
    Route::post('/issues', [BloodIssueController::class, 'store'])->name('issues.store')->middleware('permission:blood-bank.add');
    Route::get('/issues/{issue}', [BloodIssueController::class, 'show'])->name('issues.show');

    Route::get('/donors', [BloodDonorController::class, 'index'])->name('donors.index');
    Route::post('/donors', [BloodDonorController::class, 'storeDonor'])->name('donors.store')->middleware('permission:blood-bank.add');
    Route::post('/donations', [BloodDonorController::class, 'storeDonation'])->name('donations.store')->middleware('permission:blood-bank.add');
    Route::post('/groups', [BloodDonorController::class, 'storeGroup'])->name('groups.store')->middleware('permission:blood-bank.add');
    Route::post('/components', [BloodDonorController::class, 'storeComponent'])->name('components.store')->middleware('permission:blood-bank.add');
});
