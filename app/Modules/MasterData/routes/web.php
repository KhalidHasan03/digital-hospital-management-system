<?php

use App\Modules\MasterData\Http\Controllers\DoctorScheduleController;
use App\Modules\MasterData\Http\Controllers\SimpleMasterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:staff'])->group(function () {
    Route::get('masters', fn () => view('masters.index'))->name('masters.index')->middleware('permission:settings.view');

    $resources = [
        'shifts' => 'App\\Models\\Shift',
        'charge-categories' => 'App\\Models\\ChargeCategory',
        'charges' => 'App\\Models\\Charge',
        'floors' => 'App\\Models\\Floor',
        'bed-types' => 'App\\Models\\BedType',
        'bed-groups' => 'App\\Models\\BedGroup',
        'beds' => 'App\\Models\\Bed',
        'tpa-organizations' => 'App\\Models\\TpaOrganization',
        'medicine-categories' => 'App\\Models\\MedicineCategory',
        'medicine-companies' => 'App\\Models\\MedicineCompany',
        'suppliers' => 'App\\Models\\Supplier',
    ];

    foreach ($resources as $name => $model) {
        Route::get("masters/{$name}", [SimpleMasterController::class, 'index'])->name("masters.{$name}.index")->defaults('model', $model)->defaults('resource', $name)->middleware('permission:settings.view');
        Route::post("masters/{$name}", [SimpleMasterController::class, 'store'])->name("masters.{$name}.store")->defaults('model', $model)->defaults('resource', $name)->middleware('permission:settings.edit');
        Route::put("masters/{$name}/{id}", [SimpleMasterController::class, 'update'])->name("masters.{$name}.update")->defaults('model', $model)->defaults('resource', $name)->middleware('permission:settings.edit');
        Route::delete("masters/{$name}/{id}", [SimpleMasterController::class, 'destroy'])->name("masters.{$name}.destroy")->defaults('model', $model)->defaults('resource', $name)->middleware('permission:settings.edit');
    }

    Route::get('masters/doctor-schedules', [DoctorScheduleController::class, 'index'])->name('masters.doctor-schedules.index')->middleware('permission:settings.view');
    Route::post('masters/doctor-schedules', [DoctorScheduleController::class, 'store'])->name('masters.doctor-schedules.store')->middleware('permission:settings.edit');
    Route::delete('masters/doctor-schedules/{schedule}', [DoctorScheduleController::class, 'destroy'])->name('masters.doctor-schedules.destroy')->middleware('permission:settings.edit');
});
