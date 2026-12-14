<?php

use App\Modules\Case\Http\Controllers\CaseLookupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    Route::get('cases/open', [CaseLookupController::class, 'openCases'])->name('cases.open')->middleware('permission:patients.view');
});
