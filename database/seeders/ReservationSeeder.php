<?php

namespace Database\Seeders;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = Room::where('is_active', true)->orderBy('id')->get()->values();
        $mahasiswa = User::where('role', User::ROLE_MAHASISWA)->orderBy('id')->get()->values();
        $pengelola = User::where('role', User::ROLE_PENGELOLA)->orderBy('id')->first();

        // [indeks ruang, +hari, mulai, selesai, status, keperluan, peserta]
        // Reservasi 'approved' pada ruang & hari yang sama sengaja tidak saling beririsan.
        $contoh = [
            [0, 1, '08:00', '10:00', 'approved', 'Rapat himpunan mahasiswa', 20],
            [0, 1, '10:00', '12:00', 'approved', 'Seminar proposal skripsi', 30],
            [1, 1, '13:00', '15:00', 'pending', 'Praktikum tambahan basis data', 25],
            [2, 2, '09:00', '11:00', 'pending', 'Diskusi kelompok capstone', 10],
            [2, 2, '11:00', '12:30', 'rejected', 'Latihan presentasi', 15],
            [3, 3, '14:00', '16:00', 'approved', 'Workshop pengenalan framework', 40],
            [1, 4, '08:00', '09:30', 'cancelled', 'Konsultasi kelompok', 8],
            [4, 5, '13:00', '15:00', 'pending', 'Rapat panitia kegiatan', 12],
        ];

        Reservation::unguarded(function () use ($contoh, $rooms, $mahasiswa, $pengelola) {
            foreach ($contoh as $i => [$ruang, $hari, $mulai, $selesai, $status, $keperluan, $peserta]) {
                $diproses = in_array($status, [Reservation::STATUS_APPROVED, Reservation::STATUS_REJECTED], true);

                Reservation::create([
                    'user_id' => $mahasiswa[$i % $mahasiswa->count()]->id,
                    'room_id' => $rooms[$ruang]->id,
                    'tanggal' => now()->addDays($hari)->toDateString(),
                    'jam_mulai' => $mulai.':00',
                    'jam_selesai' => $selesai.':00',
                    'jumlah_peserta' => $peserta,
                    'keperluan' => $keperluan,
                    'status' => $status,
                    'catatan_pengelola' => $status === Reservation::STATUS_REJECTED ? 'Jadwal dialihkan ke ruang lain.' : null,
                    'approved_by' => $diproses ? $pengelola->id : null,
                    'approved_at' => $diproses ? now() : null,
                ]);
            }
        });
    }
}
