<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian backend (alur utama, input tidak valid, akses tanpa izin, kasus batas).
 * Anggota 3 dapat menambah skenario lain di file ini.
 */
class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Room $room, array $override = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'jumlah_peserta' => 10,
            'keperluan' => 'Rapat himpunan mahasiswa',
        ], $override);
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get(route('reservations.index'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_dapat_mengajukan_reservasi_valid(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room))
            ->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'status' => Reservation::STATUS_PENDING,
        ]);
    }

    public function test_input_tidak_valid_ditolak(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 10]);

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, ['jam_selesai' => '08:00']))
            ->assertSessionHasErrors('jam_selesai');

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, ['jumlah_peserta' => 11]))
            ->assertSessionHasErrors('jumlah_peserta');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_mahasiswa_tidak_dapat_mengakses_manajemen_ruang(): void
    {
        $mahasiswa = User::factory()->create();

        $this->actingAs($mahasiswa)->get(route('rooms.index'))->assertForbidden();
        $this->actingAs($mahasiswa)->post(route('rooms.store'), ['nama' => 'X'])->assertForbidden();
    }

    public function test_mahasiswa_tidak_dapat_melihat_reservasi_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $pemilik->id]);

        $this->actingAs($lain)->get(route('reservations.show', $reservation))->assertForbidden();
    }

    public function test_jadwal_menempel_diperbolehkan_tetapi_beririsan_ditolak(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();
        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
        ]);

        // Kasus batas: mulai tepat saat reservasi lain selesai -> boleh
        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, ['jam_mulai' => '11:00', 'jam_selesai' => '12:00']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('reservations', 2);

        // Beririsan -> ditolak dengan error 'reservasi'
        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, ['jam_mulai' => '10:00', 'jam_selesai' => '12:00']))
            ->assertSessionHasErrors('reservasi');
        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_pengelola_dapat_menyetujui_dan_mahasiswa_tidak(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $mahasiswa = User::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $mahasiswa->id]);

        $this->actingAs($mahasiswa)
            ->post(route('reservations.approve', $reservation))
            ->assertForbidden();

        $this->actingAs($pengelola)
            ->post(route('reservations.approve', $reservation))
            ->assertRedirect(route('reservations.show', $reservation));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_APPROVED,
            'approved_by' => $pengelola->id,
        ]);
    }

    public function test_reservasi_bentrok_tidak_dapat_disetujui(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $room = Room::factory()->create();
        $tanggal = now()->addDay()->toDateString();

        Reservation::factory()->approved()->create([
            'room_id' => $room->id, 'tanggal' => $tanggal, 'jam_mulai' => '09:00:00', 'jam_selesai' => '11:00:00',
        ]);
        // Diajukan sebelum yang lain disetujui, sehingga tersimpan sebagai pending
        $pending = Reservation::factory()->create([
            'room_id' => $room->id, 'tanggal' => $tanggal, 'jam_mulai' => '10:00:00', 'jam_selesai' => '12:00:00',
        ]);

        $this->actingAs($pengelola)
            ->post(route('reservations.approve', $pending))
            ->assertSessionHasErrors('reservasi');

        $this->assertDatabaseHas('reservations', ['id' => $pending->id, 'status' => Reservation::STATUS_PENDING]);
    }

    public function test_penolakan_wajib_disertai_alasan(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $reservation = Reservation::factory()->create();

        $this->actingAs($pengelola)
            ->post(route('reservations.reject', $reservation), [])
            ->assertSessionHasErrors('catatan_pengelola');
    }

    public function test_pemilik_dapat_membatalkan_reservasi(): void
    {
        $mahasiswa = User::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $mahasiswa->id]);

        $this->actingAs($mahasiswa)
            ->delete(route('reservations.destroy', $reservation))
            ->assertRedirect(route('reservations.index'));

        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => Reservation::STATUS_CANCELLED]);
    }

    public function test_ruang_dengan_riwayat_reservasi_tidak_dapat_dihapus(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $reservation = Reservation::factory()->create();

        $this->actingAs($pengelola)
            ->delete(route('rooms.destroy', $reservation->room))
            ->assertSessionHasErrors('ruang');

        $this->assertDatabaseHas('rooms', ['id' => $reservation->room_id]);
    }
}
