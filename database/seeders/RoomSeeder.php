<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public function run(): void
    {
        $rooms = [
            ['Ruang Seminar A', 'Gedung Fakultas Lantai 2', 50, 'Proyektor, AC, Sound system'],
            ['Laboratorium Komputer 1', 'Gedung Laboratorium Lantai 1', 30, 'PC 30 unit, AC, Proyektor'],
            ['Ruang Diskusi 1', 'Perpustakaan Lantai 2', 15, 'Papan tulis, AC, Stop kontak'],
            ['Aula Fakultas', 'Gedung Fakultas Lantai 1', 100, 'Panggung, Sound system, Proyektor'],
            ['Ruang Rapat Dekanat', 'Gedung Dekanat Lantai 3', 20, 'Meja rapat, AC, TV layar lebar'],
            ['Ruang Kelas B-201 (renovasi)', 'Gedung B Lantai 2', 40, 'Sedang renovasi'],
        ];

        foreach ($rooms as $i => [$nama, $lokasi, $kapasitas, $fasilitas]) {
            Room::updateOrCreate(
                ['nama' => $nama],
                [
                    'lokasi' => $lokasi,
                    'kapasitas' => $kapasitas,
                    'fasilitas' => $fasilitas,
                    'is_active' => $i !== 5, // satu ruang nonaktif sebagai contoh kasus batas
                ]
            );
        }
    }
}
