<?php

use App\Modules\Hr\Http\Controllers\AttendanceController;
use App\Modules\Hr\Http\Controllers\LeaveController;
use App\Modules\Hr\Http\Controllers\PayrollController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->prefix('hr')->name('hr.')->group(function () {
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index')->middleware('permission:hr.view');
    Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store')->middleware('permission:hr.add');
    Route::post('attendance/qr-check-in', [AttendanceController::class, 'qrCheckIn'])->name('attendance.qr')->middleware('permission:hr.add');
    Route::post('attendance/roster', [AttendanceController::class, 'storeRoster'])->name('attendance.roster.store')->middleware('permission:hr.edit');

    Route::get('leaves', [LeaveController::class, 'index'])->name('leaves.index')->middleware('permission:hr.view');
    Route::post('leave-types', [LeaveController::class, 'storeType'])->name('leave-types.store')->middleware('permission:hr.add');
    Route::post('leave-requests', [LeaveController::class, 'storeRequest'])->name('leaves.request.store')->middleware('permission:hr.add');
    Route::patch('leave-requests/{leaveRequest}/decide', [LeaveController::class, 'decide'])->name('leaves.decide')->middleware('permission:hr.edit');

    Route::get('payroll', [PayrollController::class, 'index'])->name('payroll.index')->middleware('permission:hr.view');
    Route::post('payroll/generate', [PayrollController::class, 'generate'])->name('payroll.generate')->middleware('permission:hr.add');
    Route::post('payroll/{payroll}/paid', [PayrollController::class, 'markPaid'])->name('payroll.paid')->middleware('permission:hr.edit');
    Route::get('payroll/{payroll}/payslip', [PayrollController::class, 'payslip'])->name('payroll.payslip')->middleware('permission:hr.view');
});
