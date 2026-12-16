<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservationRequest;
use App\Models\Reservation;
use App\Models\Room;
use App\Services\ReservationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(private ReservationService $service)
    {
    }

    /** Mahasiswa: hanya reservasi miliknya. Pengelola: semua reservasi. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Reservation::class);

        $request->validate([
            'status' => ['nullable', Rule::in(Reservation::STATUSES)],
        ]);

        $user = $request->user();

        $reservations = Reservation::with(['room', 'user'])
            ->when(! $user->isPengelola(), fn ($q) => $q->where('user_id', $user->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->orderByDesc('tanggal')
            ->orderByDesc('jam_mulai')
            ->paginate(10)
            ->withQueryString();

        return view('reservations.index', compact('reservations'));
    }

    public function create(): View
    {
        Gate::authorize('create', Reservation::class);

        return view('reservations.create', [
            'rooms' => $this->activeRooms(),
            'approvedSchedules' => $this->approvedSchedules(),
        ]);
    }

    public function store(ReservationRequest $request): RedirectResponse
    {
        Gate::authorize('create', Reservation::class);

        $reservation = $this->service->create($request->user(), $request->validated());

        return redirect()->route('reservations.show', $reservation)
            ->with('success', 'Reservasi berhasil diajukan dan menunggu persetujuan pengelola.');
    }

    public function show(Reservation $reservation): View
    {
        Gate::authorize('view', $reservation);

        $reservation->load(['room', 'user', 'approver']);

        return view('reservations.show', compact('reservation'));
    }

    public function edit(Reservation $reservation): View
    {
        Gate::authorize('update', $reservation);

        return view('reservations.edit', [
            'reservation' => $reservation,
            'rooms' => $this->activeRooms(),
            'approvedSchedules' => $this->approvedSchedules($reservation->id),
        ]);
    }

    public function update(ReservationRequest $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $this->service->update($reservation, $request->validated());

        return redirect()->route('reservations.show', $reservation)
            ->with('success', 'Reservasi berhasil diperbarui.');
    }

    /** DELETE = pembatalan (status berubah ke 'cancelled', riwayat tetap ada). */
    public function destroy(Reservation $reservation): RedirectResponse
    {
        Gate::authorize('cancel', $reservation);

        $this->service->cancel($reservation);

        return redirect()->route('reservations.index')->with('success', 'Reservasi berhasil dibatalkan.');
    }

    private function activeRooms()
    {
        return Room::where('is_active', true)->orderBy('nama')->get();
    }

    private function approvedSchedules(?int $excludeId = null): array
    {
        return Reservation::query()
            ->where('status', Reservation::STATUS_APPROVED)
            ->whereDate('tanggal', '>=', now()->toDateString())
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->orderBy('jam_mulai')
            ->get(['room_id', 'tanggal', 'jam_mulai', 'jam_selesai'])
            ->groupBy(fn (Reservation $r) => $r->room_id.'|'.$r->tanggal->toDateString())
            ->map(fn ($items) => $items->map(fn (Reservation $r) => $r->rentangWaktu())->values())
            ->all();
    }
}
