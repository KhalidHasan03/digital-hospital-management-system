<?php

use App\Modules\Ambulance\Http\Controllers\AmbulanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('ambulance')->name('ambulance.')->group(function () {
    Route::get('/', [AmbulanceController::class, 'index'])->name('index')->middleware('permission:ambulance.view');
    Route::post('/vehicles', [AmbulanceController::class, 'storeAmbulance'])->name('vehicles.store')->middleware('permission:ambulance.add');
    Route::post('/calls', [AmbulanceController::class, 'storeCall'])->name('calls.store')->middleware('permission:ambulance.add');
});
