<?php

namespace App\Services;

use App\Exceptions\ReservationConflictException;
use App\Exceptions\ReservationException;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh logika bisnis reservasi ada di sini (bukan di controller),
 * sehingga mudah diuji dan dijelaskan saat ujian individu.
 */
class ReservationService
{
    /** Pengajuan baru oleh mahasiswa. Bentrok dicek sejak pengajuan (Alternatif B). */
    public function create(User $user, array $data): Reservation
    {
        $data = $this->normalize($data);

        $this->assertNoConflict($data['room_id'], $data['tanggal'], $data['jam_mulai'], $data['jam_selesai']);

        return $user->reservations()->create($data);
    }

    /** Ubah pengajuan; hanya boleh saat masih pending. */
    public function update(Reservation $reservation, array $data): Reservation
    {
        if ($reservation->status !== Reservation::STATUS_PENDING) {
            throw new ReservationException('Hanya reservasi berstatus menunggu yang dapat diubah.');
        }

        $data = $this->normalize($data);

        $this->assertNoConflict(
            $data['room_id'], $data['tanggal'], $data['jam_mulai'], $data['jam_selesai'], $reservation->id
        );

        $reservation->update($data);

        return $reservation;
    }

    /** "Hapus" reservasi = dibatalkan (riwayat tetap tersimpan untuk audit). */
    public function cancel(Reservation $reservation): Reservation
    {
        if (! $reservation->isCancellable()) {
            throw new ReservationException('Reservasi ini tidak dapat dibatalkan.');
        }

        $reservation->status = Reservation::STATUS_CANCELLED;
        $reservation->save();

        return $reservation;
    }

    /**
     * Setujui reservasi. Dibungkus transaksi + lock pada baris ruang agar dua
     * persetujuan bersamaan untuk ruang yang sama tidak bisa sama-sama lolos.
     */
    public function approve(Reservation $reservation, User $pengelola, ?string $catatan = null): Reservation
    {
        return DB::transaction(function () use ($reservation, $pengelola, $catatan) {
            Room::whereKey($reservation->room_id)->lockForUpdate()->first();
            $fresh = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            $this->assertPending($fresh);
            $this->assertNoConflict(
                $fresh->room_id,
                $fresh->tanggal->toDateString(),
                $fresh->jam_mulai,
                $fresh->jam_selesai,
                $fresh->id
            );

            return $this->finalize($fresh, Reservation::STATUS_APPROVED, $pengelola, $catatan);
        });
    }

    /** Tolak reservasi (catatan alasan wajib, divalidasi di controller). */
    public function reject(Reservation $reservation, User $pengelola, string $catatan): Reservation
    {
        return DB::transaction(function () use ($reservation, $pengelola, $catatan) {
            $fresh = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            $this->assertPending($fresh);

            return $this->finalize($fresh, Reservation::STATUS_REJECTED, $pengelola, $catatan);
        });
    }

    /**
     * Dua rentang waktu bentrok jika: mulai_baru < selesai_lama DAN selesai_baru > mulai_lama.
     * Hanya reservasi berstatus approved yang dihitung. Jadwal yang saling
     * menempel (selesai 11:00, mulai 11:00) TIDAK dianggap bentrok.
     */
    public function findConflict(
        int $roomId,
        string $tanggal,
        string $mulai,
        string $selesai,
        ?int $ignoreId = null
    ): ?Reservation {
        return Reservation::query()
            ->where('room_id', $roomId)
            ->whereDate('tanggal', $tanggal)
            ->where('status', Reservation::STATUS_APPROVED)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->first();
    }

    private function assertNoConflict(
        int $roomId,
        string $tanggal,
        string $mulai,
        string $selesai,
        ?int $ignoreId = null
    ): void {
        $conflict = $this->findConflict($roomId, $tanggal, $mulai, $selesai, $ignoreId);

        if ($conflict) {
            throw new ReservationConflictException(
                'Jadwal bentrok dengan reservasi yang sudah disetujui ('.$conflict->rentangWaktu().'). Pilih waktu atau ruang lain.'
            );
        }
    }

    private function assertPending(Reservation $reservation): void
    {
        if ($reservation->status !== Reservation::STATUS_PENDING) {
            throw new ReservationException('Reservasi ini sudah diproses sebelumnya.', 409);
        }
    }

    private function finalize(Reservation $reservation, string $status, User $pengelola, ?string $catatan): Reservation
    {
        $reservation->status = $status;
        $reservation->approved_by = $pengelola->id;
        $reservation->approved_at = now();
        $reservation->catatan_pengelola = $catatan;
        $reservation->save();

        return $reservation;
    }

    /** Samakan format jam menjadi H:i:s agar perbandingan di database konsisten. */
    private function normalize(array $data): array
    {
        foreach (['jam_mulai', 'jam_selesai'] as $key) {
            if (isset($data[$key]) && strlen($data[$key]) === 5) {
                $data[$key] .= ':00';
            }
        }

        return $data;
    }
}
