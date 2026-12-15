<?php

use App\Modules\Vital\Http\Controllers\BirthDeathController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('vital')->name('vital.')->group(function () {
    Route::get('/', [BirthDeathController::class, 'index'])->name('index')->middleware('permission:vital.view');
    Route::post('/births', [BirthDeathController::class, 'storeBirth'])->name('births.store')->middleware('permission:vital.add');
    Route::post('/deaths', [BirthDeathController::class, 'storeDeath'])->name('deaths.store')->middleware('permission:vital.add');
    Route::get('/births/{birthRecord}/certificate', [BirthDeathController::class, 'birthCertificate'])->name('births.certificate')->middleware('permission:vital.view');
    Route::get('/deaths/{deathRecord}/certificate', [BirthDeathController::class, 'deathCertificate'])->name('deaths.certificate')->middleware('permission:vital.view');
});
