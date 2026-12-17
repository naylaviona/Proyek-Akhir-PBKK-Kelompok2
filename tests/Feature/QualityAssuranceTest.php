<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QualityAssuranceTest extends TestCase
{
    use RefreshDatabase;

    private function payload(Room $room, array $override = []): array
    {
        return array_merge([
            'room_id' => $room->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'jumlah_peserta' => 10,
            'keperluan' => 'Kegiatan akademik mahasiswa',
        ], $override);
    }

    // === KASUS BATAS (BOUNDARY CASES) ===

    public function test_batas_jam_operasional_dan_durasi_maksimal_4_jam_ditegakkan(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 20]);

        // Tepat batas bawah 07:00 dan durasi tepat 4 jam (07:00 - 11:00) -> diterima
        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, [
                'jam_mulai' => '07:00',
                'jam_selesai' => '11:00',
            ]))
            ->assertSessionHasNoErrors();

        // Tepat batas atas 20:00 -> diterima
        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, [
                'jam_mulai' => '16:00',
                'jam_selesai' => '20:00',
            ]))
            ->assertSessionHasNoErrors();

        // Di luar jam operasional (06:59 dan 20:01) -> ditolak
        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, [
                'jam_mulai' => '06:59',
                'jam_selesai' => '08:00',
            ]))
            ->assertSessionHasErrors('jam_mulai');

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, [
                'jam_mulai' => '19:00',
                'jam_selesai' => '20:01',
            ]))
            ->assertSessionHasErrors('jam_mulai');

        // Durasi 4 jam 1 menit -> ditolak
        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, [
                'jam_mulai' => '11:00',
                'jam_selesai' => '15:01',
            ]))
            ->assertSessionHasErrors('jam_selesai');

        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_batas_kapasitas_tepat_sama_diterima_sedangkan_nol_ditolak(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 15]);

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, ['jumlah_peserta' => 15]))
            ->assertSessionHasNoErrors();

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($room, ['jumlah_peserta' => 0]))
            ->assertSessionHasErrors('jumlah_peserta');

        $this->assertDatabaseCount('reservations', 1);
    }

    // === INPUT TIDAK VALID (INVALID INPUT) ===

    public function test_tanggal_masa_lalu_ruang_nonaktif_dan_keperluan_pendek_ditolak(): void
    {
        $mahasiswa = User::factory()->create();
        $roomAktif = Room::factory()->create(['kapasitas' => 20]);
        $roomNonaktif = Room::factory()->create(['kapasitas' => 20, 'is_active' => false]);

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($roomAktif, [
                'tanggal' => now()->subDay()->toDateString(),
            ]))
            ->assertSessionHasErrors('tanggal');

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($roomNonaktif))
            ->assertSessionHasErrors('room_id');

        $this->actingAs($mahasiswa)
            ->post(route('reservations.store'), $this->payload($roomAktif, [
                'keperluan' => 'Tes',
            ]))
            ->assertSessionHasErrors('keperluan');

        $this->assertDatabaseCount('reservations', 0);
    }

    // === AKSES TANPA IZIN & KEAMANAN (UNAUTHORIZED ACCESS & SECURITY) ===

    public function test_pencegahan_mass_assignment_status_dan_role_saat_pengajuan_dan_registrasi(): void
    {
        // Registrasi tidak boleh menaikkan role menjadi pengelola
        $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@contoh.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_PENGELOLA,
        ])->assertRedirect();

        $registered = User::where('email', 'baru@contoh.test')->firstOrFail();
        $this->assertSame(User::ROLE_MAHASISWA, $registered->role);

        // Pengajuan reservasi dengan payload status=approved tetap tersimpan sebagai pending
        $room = Room::factory()->create(['kapasitas' => 30]);
        $this->actingAs($registered)
            ->post(route('reservations.store'), $this->payload($room, [
                'status' => Reservation::STATUS_APPROVED,
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'user_id' => $registered->id,
            'status' => Reservation::STATUS_PENDING,
            'approved_by' => null,
        ]);
    }

    public function test_mahasiswa_tidak_dapat_mengubah_reservasi_yang_sudah_diproses_atau_membatalkan_milik_orang_lain(): void
    {
        $pemilik = User::factory()->create();
        $orangLain = User::factory()->create();

        $approved = Reservation::factory()->approved()->create([
            'user_id' => $pemilik->id,
        ]);

        // Pemilik tidak dapat mengubah reservasi yang sudah approved
        $this->actingAs($pemilik)
            ->put(route('reservations.update', $approved), $this->payload($approved->room))
            ->assertForbidden();

        // Mahasiswa lain tidak dapat membatalkan reservasi milik pemilik
        $this->actingAs($orangLain)
            ->delete(route('reservations.destroy', $approved))
            ->assertForbidden();

        $this->assertDatabaseHas('reservations', [
            'id' => $approved->id,
            'status' => Reservation::STATUS_APPROVED,
        ]);
    }

    public function test_pengelola_tidak_dapat_memproses_ulang_reservasi_yang_sudah_diproses(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $approved = Reservation::factory()->approved()->create();

        $this->actingAs($pengelola)
            ->post(route('reservations.approve', $approved))
            ->assertForbidden();

        $this->actingAs($pengelola)
            ->post(route('reservations.reject', $approved), ['catatan_pengelola' => 'Dibatalkan sepihak'])
            ->assertForbidden();
    }

    // === ALUR NORMAL TAMBAHAN (NORMAL FLOWS) ===

    public function test_mahasiswa_dapat_mengubah_reservasi_pending_miliknya(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 30]);
        $reservation = Reservation::factory()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'status' => Reservation::STATUS_PENDING,
        ]);

        $this->actingAs($mahasiswa)
            ->put(route('reservations.update', $reservation), $this->payload($room, [
                'keperluan' => 'Rapat evaluasi yang diperbarui',
            ]))
            ->assertRedirect(route('reservations.show', $reservation));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'keperluan' => 'Rapat evaluasi yang diperbarui',
            'status' => Reservation::STATUS_PENDING,
        ]);
    }

    public function test_pengelola_dapat_menolak_reservasi_dengan_alasan_valid(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $reservation = Reservation::factory()->create(['status' => Reservation::STATUS_PENDING]);

        $this->actingAs($pengelola)
            ->post(route('reservations.reject', $reservation), [
                'catatan_pengelola' => 'Ruang sedang dipakai agenda fakultas.',
            ])
            ->assertRedirect(route('reservations.show', $reservation));

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'status' => Reservation::STATUS_REJECTED,
            'catatan_pengelola' => 'Ruang sedang dipakai agenda fakultas.',
            'approved_by' => $pengelola->id,
        ]);
    }

    public function test_pengelola_dapat_menambah_mengubah_dan_menghapus_ruang_tanpa_riwayat(): void
    {
        $pengelola = User::factory()->pengelola()->create();

        $this->actingAs($pengelola)
            ->post(route('rooms.store'), [
                'nama' => 'Ruang Studio Riset',
                'lokasi' => 'Gedung Lab Lantai 3',
                'kapasitas' => 24,
                'fasilitas' => 'Smart TV, AC',
                'is_active' => '1',
            ])
            ->assertRedirect(route('rooms.index'));

        $room = Room::where('nama', 'Ruang Studio Riset')->firstOrFail();

        $this->actingAs($pengelola)
            ->put(route('rooms.update', $room), [
                'nama' => 'Ruang Studio Riset Updated',
                'lokasi' => 'Gedung Lab Lantai 3',
                'kapasitas' => 28,
                'fasilitas' => 'Smart TV, AC, Whiteboard',
                'is_active' => '1',
            ])
            ->assertRedirect(route('rooms.index'));

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'nama' => 'Ruang Studio Riset Updated',
            'kapasitas' => 28,
        ]);

        $this->actingAs($pengelola)
            ->delete(route('rooms.destroy', $room))
            ->assertRedirect(route('rooms.index'));

        $this->assertDatabaseMissing('rooms', ['id' => $room->id]);
    }

    public function test_filter_status_pada_daftar_reservasi_bekerja_sesuai_parameter(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();

        Reservation::factory()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'keperluan' => 'Agenda Menunggu Unik',
            'status' => Reservation::STATUS_PENDING,
        ]);
        Reservation::factory()->approved()->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
            'keperluan' => 'Agenda Disetujui Unik',
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('reservations.index', ['status' => Reservation::STATUS_PENDING]))
            ->assertOk()
            ->assertSee('Agenda Menunggu Unik')
            ->assertDontSee('Agenda Disetujui Unik');
    }

    public function test_paginasi_daftar_reservasi_menggunakan_bahasa_indonesia(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create();

        Reservation::factory()->count(11)->create([
            'user_id' => $mahasiswa->id,
            'room_id' => $room->id,
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('reservations.index'))
            ->assertOk()
            ->assertSee('Menampilkan')
            ->assertSee('sampai')
            ->assertSee('hasil')
            ->assertDontSee('Showing');
    }
}
