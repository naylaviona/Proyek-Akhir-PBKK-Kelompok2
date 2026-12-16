<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data sintetis (bukan data pribadi nyata).
 * Kata sandi diambil dari SEED_PASSWORD di .env (tidak di-commit);
 * jika kosong, dibuat acak dan ditampilkan di terminal.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEED_PASSWORD') ?: Str::random(12);

        User::unguarded(function () use ($password) {
            foreach ([1, 2] as $i) {
                User::updateOrCreate(
                    ['email' => "pengelola{$i}@contoh.test"],
                    ['name' => "Pengelola Ruang {$i}", 'password' => $password, 'role' => User::ROLE_PENGELOLA, 'email_verified_at' => now()]
                );
            }

            $mahasiswaUtama = [
                1 => 'Budi Santoso',
                2 => 'Siti Aminah',
            ];

            foreach ($mahasiswaUtama as $i => $nama) {
                User::updateOrCreate(
                    ['email' => "mahasiswa{$i}@contoh.test"],
                    ['name' => $nama, 'password' => $password, 'role' => User::ROLE_MAHASISWA, 'email_verified_at' => now()]
                );
            }
        });

        // Mahasiswa tambahan dengan nama Indonesia (Faker id_ID)
        User::factory()
            ->count(6)
            ->state(fn () => ['name' => fake('id_ID')->name()])
            ->create(['password' => $password]);

        if (! env('SEED_PASSWORD')) {
            $this->command?->warn("SEED_PASSWORD belum diatur. Kata sandi sementara semua akun contoh: {$password}");
        }
    }
}
