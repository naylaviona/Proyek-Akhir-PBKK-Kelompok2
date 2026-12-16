<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationApprovalController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Breeze memakai route('dashboard') setelah login -> arahkan ke daftar reservasi
Route::get('/dashboard', fn () => redirect()->route('reservations.index'))
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Profil (bawaan Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Mahasiswa & pengelola (hak akses data dijaga ReservationPolicy)
    Route::resource('reservations', ReservationController::class);

    // Khusus pengelola
    Route::middleware('role:pengelola')->group(function () {
        Route::post('reservations/{reservation}/approve', [ReservationApprovalController::class, 'approve'])
            ->name('reservations.approve');
        Route::post('reservations/{reservation}/reject', [ReservationApprovalController::class, 'reject'])
            ->name('reservations.reject');

        Route::resource('rooms', RoomController::class)->except('show');
    });
});

require __DIR__.'/auth.php';
