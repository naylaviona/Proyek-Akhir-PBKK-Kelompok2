<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationApprovalController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RoomController;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Ringkasan dasbor sesuai peran (pengelola: semua data, mahasiswa: miliknya)
Route::get('/dashboard', function (Request $request) {
    $user = $request->user();
    $baseQuery = Reservation::query()
        ->when(! $user->isPengelola(), fn ($q) => $q->where('user_id', $user->id));

    $counts = (clone $baseQuery)
        ->selectRaw('status, count(*) as total')
        ->groupBy('status')
        ->pluck('total', 'status');

    $recentReservations = (clone $baseQuery)
        ->with(['room', 'user'])
        ->orderByDesc('created_at')
        ->orderByDesc('id')
        ->limit(5)
        ->get();

    return view('dashboard', [
        'counts' => $counts,
        'recentReservations' => $recentReservations,
    ]);
})
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    // Profil (bawaan Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Mahasiswa & pengelola (hak akses data dijaga ReservationPolicy)
    Route::get('reservations/recommendations', [ReservationController::class, 'recommendations'])
        ->name('reservations.recommendations');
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
