<?php

use App\Modules\Bed\Http\Controllers\BedStatusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    Route::get('beds/status', [BedStatusController::class, 'index'])->name('beds.status')->middleware('permission:beds.view');
});
