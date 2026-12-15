<?php

use App\Modules\Referral\Http\Controllers\ReferralController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('referrals')->name('referrals.')->group(function () {
    Route::get('/', [ReferralController::class, 'index'])->name('index')->middleware('permission:referral.view');
    Route::post('/persons', [ReferralController::class, 'storePerson'])->name('persons.store')->middleware('permission:referral.add');
    Route::post('/commissions', [ReferralController::class, 'generate'])->name('commissions.store')->middleware('permission:referral.add');
    Route::patch('/commissions/{referralRecord}/paid', [ReferralController::class, 'markPaid'])->name('commissions.paid')->middleware('permission:referral.edit');
});
