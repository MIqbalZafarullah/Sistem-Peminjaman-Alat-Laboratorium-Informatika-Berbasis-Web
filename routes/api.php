<?php

use App\Http\Controllers\AdminLoanController;
use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\LoanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — LabPinjam REST API (Sanctum Token Auth)
|--------------------------------------------------------------------------
*/

Route::post('/login', [AuthenticationController::class, 'login'])->name('api.login');
Route::post('/register', [AuthenticationController::class, 'register'])->name('api.register');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthenticationController::class, 'logout'])->name('api.logout');
    Route::get('/me', [AuthenticationController::class, 'me'])->name('api.me');

    Route::get('/equipments', [EquipmentController::class, 'index'])->name('api.equipments.index');
    Route::get('/equipments/{equipment}', [EquipmentController::class, 'show'])->name('api.equipments.show');
    Route::get('/equipments/{equipment}/availability', [EquipmentController::class, 'checkAvailability'])
        ->name('api.equipments.availability');

    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/loans', [LoanController::class, 'index'])->name('api.loans.index');
        Route::post('/loans', [LoanController::class, 'store'])->name('api.loans.store');
        Route::get('/loans/{loan}', [LoanController::class, 'show'])->name('api.loans.show');
        Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel'])->name('api.loans.cancel');
        Route::delete('/loans/{loan}', [LoanController::class, 'destroy'])->name('api.loans.destroy');
    });

    Route::prefix('admin')->name('api.admin.')->middleware('role:admin')->group(function () {
        Route::get('/equipments', [EquipmentController::class, 'index'])->name('equipments.index');
        Route::post('/equipments', [EquipmentController::class, 'store'])->name('equipments.store');
        Route::put('/equipments/{equipment}', [EquipmentController::class, 'update'])->name('equipments.update');
        Route::patch('/equipments/{equipment}', [EquipmentController::class, 'update']);
        Route::delete('/equipments/{equipment}', [EquipmentController::class, 'destroy'])->name('equipments.destroy');

        Route::get('/loans', [AdminLoanController::class, 'index'])->name('loans.index');
        Route::get('/loans/overdue', [AdminLoanController::class, 'overdue'])->name('loans.overdue');
        Route::get('/loans/{loan}', [AdminLoanController::class, 'show'])->name('loans.show');
        Route::patch('/loans/{loan}/approve', [AdminLoanController::class, 'approve'])->name('loans.approve');
        Route::patch('/loans/{loan}/reject', [AdminLoanController::class, 'reject'])->name('loans.reject');
        Route::patch('/loans/{loan}/return', [AdminLoanController::class, 'markReturned'])->name('loans.return');
    });
});
