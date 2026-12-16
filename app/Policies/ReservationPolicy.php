<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return true; // daftar difilter di controller: mahasiswa hanya miliknya
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $user->isPengelola() || $reservation->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Hanya pemilik, dan hanya selama masih menunggu persetujuan. */
    public function update(User $user, Reservation $reservation): bool
    {
        return $reservation->user_id === $user->id
            && $reservation->status === Reservation::STATUS_PENDING;
    }

    /** Pemilik atau pengelola dapat membatalkan reservasi aktif yang belum lewat. */
    public function cancel(User $user, Reservation $reservation): bool
    {
        return ($user->isPengelola() || $reservation->user_id === $user->id)
            && $reservation->isCancellable();
    }

    /** Setujui / tolak: khusus pengelola, hanya untuk status pending. */
    public function process(User $user, Reservation $reservation): bool
    {
        return $user->isPengelola() && $reservation->status === Reservation::STATUS_PENDING;
    }
}
