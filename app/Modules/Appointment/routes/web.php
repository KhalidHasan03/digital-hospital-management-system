<?php

use App\Modules\Appointment\Http\Controllers\AppointmentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index')->middleware('permission:appointments.view');
    Route::get('appointments/create', [AppointmentController::class, 'create'])->name('appointments.create')->middleware('permission:appointments.add');
    Route::post('appointments', [AppointmentController::class, 'store'])->name('appointments.store')->middleware('permission:appointments.add');
    Route::get('appointments/{appointment}', [AppointmentController::class, 'show'])->name('appointments.show')->middleware('permission:appointments.view');
    Route::patch('appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->name('appointments.status')->middleware('permission:appointments.edit');
    Route::post('appointments/{appointment}/payment', [AppointmentController::class, 'storePayment'])->name('appointments.payment')->middleware('permission:billing.add');
});
