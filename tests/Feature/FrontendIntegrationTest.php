<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_menampilkan_judul_dan_tautan_masuk_daftar(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Sistem Reservasi Ruang Kampus')
            ->assertSee(route('login'))
            ->assertSee(route('register'));
    }

    public function test_dashboard_dan_navigasi_mahasiswa_hanya_menampilkan_miliknya_tanpa_menu_ruang(): void
    {
        $mahasiswaA = User::factory()->create();
        $mahasiswaB = User::factory()->create();
        $room = Room::factory()->create(['nama' => 'Ruang Lab A']);

        Reservation::factory()->create([
            'user_id' => $mahasiswaA->id,
            'room_id' => $room->id,
            'keperluan' => 'Kegiatan Milik A',
            'status' => Reservation::STATUS_PENDING,
        ]);

        Reservation::factory()->create([
            'user_id' => $mahasiswaB->id,
            'room_id' => $room->id,
            'keperluan' => 'Kegiatan Milik B',
            'status' => Reservation::STATUS_APPROVED,
        ]);

        $response = $this->actingAs($mahasiswaA)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Kegiatan Milik A')
            ->assertDontSee('Kegiatan Milik B')
            ->assertSee(route('reservations.index'))
            ->assertDontSee(route('rooms.index'));
    }

    public function test_dashboard_dan_navigasi_pengelola_menampilkan_semua_reservasi_dan_menu_ruang(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'keperluan' => 'Seminar Mahasiswa',
            'status' => Reservation::STATUS_PENDING,
        ]);

        $response = $this->actingAs($pengelola)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Seminar Mahasiswa')
            ->assertSee(route('reservations.index'))
            ->assertSee(route('rooms.index'));
    }

    public function test_halaman_daftar_reservasi_menampilkan_label_filter_indonesia(): void
    {
        $mahasiswa = User::factory()->create();

        $this->actingAs($mahasiswa)
            ->get(route('reservations.index'))
            ->assertOk()
            ->assertSee('Menunggu persetujuan')
            ->assertSee('Disetujui')
            ->assertSee('Ditolak')
            ->assertSee('Dibatalkan');
    }

    public function test_halaman_detail_menampilkan_tombol_sesuai_peran_dan_policy(): void
    {
        $mahasiswa = User::factory()->create();
        $pengelola = User::factory()->pengelola()->create();
        $room = Room::factory()->create();

        $reservation = Reservation::factory()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Ubah')
            ->assertSee('Batalkan')
            ->assertDontSee('Setujui Reservasi');

        $this->actingAs($pengelola)
            ->get(route('reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Setujui Reservasi')
            ->assertSee('Tolak Reservasi')
            ->assertDontSee(route('reservations.edit', $reservation));
    }

    public function test_error_validasi_form_reservasi_mempertahankan_input_dan_tampil_di_form(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();

        $response = $this->actingAs($mahasiswa)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'room_id' => $room->id,
                'tanggal' => now()->addDay()->toDateString(),
                'jam_mulai' => '14:00',
                'jam_selesai' => '12:00',
                'jumlah_peserta' => 5,
                'keperluan' => 'Diskusi Kelompok PBKK',
            ]);

        $response->assertRedirect(route('reservations.create'))
            ->assertSessionHasErrors('jam_selesai');

        $this->actingAs($mahasiswa)
            ->get(route('reservations.create'))
            ->assertOk()
            ->assertSee('Diskusi Kelompok PBKK')
            ->assertSee('Terdapat kesalahan pada input Anda.');
    }
}
