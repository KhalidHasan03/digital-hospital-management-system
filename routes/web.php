<?php

use App\Http\Controllers\Branch\BranchSwitchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuickFindController;
use App\Modules\Dashboard\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth:staff', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/quick-find', QuickFindController::class)->middleware('throttle:60,1')->name('quick-find');
});

Route::middleware('auth:staff')->group(function () {
    Route::get('/branches/select', [BranchSwitchController::class, 'select'])->name('branches.select');
    Route::post('/branches/switch', [BranchSwitchController::class, 'switch'])->name('branches.switch');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
