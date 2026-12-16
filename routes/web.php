<?php

use App\Http\Controllers\AdminLoanController;
use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\LoanController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — LabPinjam Backend (MVC + Blade-Ready + JSON Fallback)
|--------------------------------------------------------------------------
*/

Route::get('/', function (Request $request) {
    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => 'LabPinjam Backend Service is running.',
            'data' => [
                'app' => config('app.name'),
            ],
        ]);
    }

    if ($user = $request->user()) {
        return redirect()->route(
            $user->isAdmin() ? 'admin.loans.index' : 'equipments.index'
        );
    }

    return response()->view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticationController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthenticationController::class, 'login'])->name('login.attempt');

    Route::get('/register', [AuthenticationController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthenticationController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticationController::class, 'logout'])->name('logout');
    Route::get('/me', [AuthenticationController::class, 'me'])->name('me');

    // Katalog alat & cek ketersediaan berdasarkan rentang tanggal (Mahasiswa & Admin).
    Route::get('/equipments', [EquipmentController::class, 'index'])->name('equipments.index');
    Route::get('/equipments/{equipment}', [EquipmentController::class, 'show'])->name('equipments.show');
    Route::get('/equipments/{equipment}/availability', [EquipmentController::class, 'checkAvailability'])
        ->name('equipments.availability');

    // Hak akses Mahasiswa: mengajukan, melihat riwayat sendiri, dan membatalkan pengajuan pending.
    Route::middleware('role:mahasiswa')->group(function () {
        Route::get('/loans', [LoanController::class, 'index'])->name('loans.index');
        Route::get('/loans/create', [LoanController::class, 'create'])->name('loans.create');
        Route::post('/loans', [LoanController::class, 'store'])->name('loans.store');
        Route::get('/loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
        Route::post('/loans/{loan}/cancel', [LoanController::class, 'cancel'])->name('loans.cancel');
        Route::delete('/loans/{loan}', [LoanController::class, 'destroy'])->name('loans.destroy');
    });

    // Hak akses Admin: CRUD alat, verifikasi peminjaman, catat pengembalian, dan pantau overdue.
    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/equipments', [EquipmentController::class, 'index'])->name('equipments.index');
        Route::get('/equipments/create', [EquipmentController::class, 'create'])->name('equipments.create');
        Route::post('/equipments', [EquipmentController::class, 'store'])->name('equipments.store');
        Route::get('/equipments/{equipment}/edit', [EquipmentController::class, 'edit'])->name('equipments.edit');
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
