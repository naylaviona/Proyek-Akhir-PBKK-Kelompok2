<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Alur persetujuan oleh pengelola (alur bisnis utama). */
class ReservationApprovalController extends Controller
{
    public function __construct(private ReservationService $service)
    {
    }

    public function approve(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('process', $reservation);

        $data = $request->validate([
            'catatan_pengelola' => ['nullable', 'string', 'max:500'],
        ]);

        $this->service->approve($reservation, $request->user(), $data['catatan_pengelola'] ?? null);

        return redirect()->route('reservations.show', $reservation)->with('success', 'Reservasi disetujui.');
    }

    public function reject(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('process', $reservation);

        $data = $request->validate([
            'catatan_pengelola' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'catatan_pengelola.required' => 'Alasan penolakan wajib diisi.',
            'catatan_pengelola.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $this->service->reject($reservation, $request->user(), $data['catatan_pengelola']);

        return redirect()->route('reservations.show', $reservation)->with('success', 'Reservasi ditolak.');
    }
}
