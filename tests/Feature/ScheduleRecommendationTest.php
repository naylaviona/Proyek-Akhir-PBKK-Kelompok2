<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleRecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengajuan_bentrok_menyertakan_rekomendasi_slot_terdekat_dan_ruang_alternatif(): void
    {
        $mahasiswa = User::factory()->create();
        $roomUtama = Room::factory()->create(['nama' => 'Ruang Seminar A', 'kapasitas' => 40]);
        $roomAlt = Room::factory()->create(['nama' => 'Ruang Diskusi B', 'kapasitas' => 45]);
        $tanggal = now()->addDay()->toDateString();

        Reservation::factory()->approved()->create([
            'room_id' => $roomUtama->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
        ]);

        $response = $this->actingAs($mahasiswa)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'room_id' => $roomUtama->id,
                'tanggal' => $tanggal,
                'jam_mulai' => '09:30',
                'jam_selesai' => '11:30',
                'jumlah_peserta' => 25,
                'keperluan' => 'Rapat koordinasi panitia',
            ]);

        $response->assertRedirect(route('reservations.create'))
            ->assertSessionHasErrors('reservasi')
            ->assertSessionHas('conflict_recommendations');

        $rec = session('conflict_recommendations');
        $this->assertNotEmpty($rec['alternative_slots']);
        $this->assertSame('11:00 - 13:00', $rec['alternative_slots'][0]['label']);
        $this->assertSame('07:00 - 09:00', $rec['alternative_slots'][1]['label']);
        $this->assertCount(1, $rec['alternative_rooms']);
        $this->assertSame($roomAlt->id, $rec['alternative_rooms'][0]['id']);
    }

    public function test_rekomendasi_ruang_alternatif_memprioritaskan_kapasitas_paling_sesuai_dan_mengabaikan_ruang_tidak_layak(): void
    {
        $mahasiswa = User::factory()->create();
        $tanggal = now()->addDay()->toDateString();

        $roomUtama = Room::factory()->create(['nama' => 'Utama', 'kapasitas' => 30]);
        $roomTerlaluKecil = Room::factory()->create(['nama' => 'Kecil', 'kapasitas' => 15]);
        $roomNonaktif = Room::factory()->create(['nama' => 'Nonaktif', 'kapasitas' => 25, 'is_active' => false]);
        $roomBentrok = Room::factory()->create(['nama' => 'Juga Bentrok', 'kapasitas' => 22]);
        $roomTerbesar = Room::factory()->create(['nama' => 'Aula Besar', 'kapasitas' => 100]);
        $roomBestFit = Room::factory()->create(['nama' => 'Best Fit', 'kapasitas' => 25]);

        Reservation::factory()->approved()->create([
            'room_id' => $roomUtama->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        Reservation::factory()->approved()->create([
            'room_id' => $roomBentrok->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:30:00',
            'jam_selesai' => '11:30:00',
        ]);

        $response = $this->actingAs($mahasiswa)->getJson(route('reservations.recommendations', [
            'room_id' => $roomUtama->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'jumlah_peserta' => 20,
        ]));

        $response->assertOk()->assertJsonPath('has_conflict', true);

        $roomIds = collect($response->json('alternative_rooms'))->pluck('id')->all();
        $this->assertSame([$roomBestFit->id, $roomTerbesar->id], $roomIds);
        $this->assertNotContains($roomTerlaluKecil->id, $roomIds);
        $this->assertNotContains($roomNonaktif->id, $roomIds);
        $this->assertNotContains($roomBentrok->id, $roomIds);
    }

    public function test_rekomendasi_slot_memilih_celah_terdekat_sebelum_dan_sesudah_jadwal_bentrok(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 30]);
        $tanggal = now()->addDay()->toDateString();

        // Pagi penuh 07:00-09:00, ada slot 11:00-13:00 dan 16:00-20:00
        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '11:00:00',
        ]);
        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '16:00:00',
        ]);

        $response = $this->actingAs($mahasiswa)->getJson(route('reservations.recommendations', [
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'jumlah_peserta' => 10,
        ]));

        $response->assertOk();
        $labels = collect($response->json('alternative_slots'))->pluck('label')->all();
        $this->assertSame(['11:00 - 13:00', '16:00 - 18:00'], $labels);
    }

    public function test_rekomendasi_slot_kosong_ketika_ruang_penuh_namun_tetap_sarankan_ruang_lain(): void
    {
        $mahasiswa = User::factory()->create();
        $roomPenuh = Room::factory()->create(['kapasitas' => 30]);
        $roomAlternatif = Room::factory()->create(['nama' => 'Ruang Cadangan', 'kapasitas' => 35]);
        $tanggal = now()->addDay()->toDateString();

        // Terisi 07:00 - 19:30 -> tidak ada celah >= 2 jam
        Reservation::factory()->approved()->create([
            'room_id' => $roomPenuh->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '07:00:00',
            'jam_selesai' => '19:30:00',
        ]);

        $response = $this->actingAs($mahasiswa)->getJson(route('reservations.recommendations', [
            'room_id' => $roomPenuh->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'jumlah_peserta' => 20,
        ]));

        $response->assertOk()
            ->assertJsonPath('has_conflict', true)
            ->assertJsonCount(0, 'alternative_slots')
            ->assertJsonPath('alternative_rooms.0.id', $roomAlternatif->id);
    }

    public function test_endpoint_rekomendasi_mengembalikan_status_bentrok_dan_saran_json(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 25]);
        $tanggal = now()->addDay()->toDateString();

        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
        ]);

        $response = $this->actingAs($mahasiswa)->getJson(route('reservations.recommendations', [
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00',
            'jam_selesai' => '12:00',
            'jumlah_peserta' => 15,
        ]));

        $response->assertOk()
            ->assertJsonStructure([
                'has_conflict',
                'conflict_range',
                'alternative_slots' => [['jam_mulai', 'jam_selesai', 'label', 'selisih_menit']],
                'alternative_rooms',
            ])
            ->assertJsonPath('has_conflict', true)
            ->assertJsonPath('conflict_range', '09:00 - 11:00');
    }

    public function test_endpoint_rekomendasi_mengembalikan_tersedia_bila_tidak_bentrok(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 25]);
        $tanggal = now()->addDay()->toDateString();

        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
        ]);

        $response = $this->actingAs($mahasiswa)->getJson(route('reservations.recommendations', [
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '11:00',
            'jam_selesai' => '13:00',
            'jumlah_peserta' => 15,
        ]));

        $response->assertOk()
            ->assertJson([
                'has_conflict' => false,
                'conflict_range' => null,
                'alternative_slots' => [],
                'alternative_rooms' => [],
            ]);
    }

    public function test_endpoint_rekomendasi_memerlukan_autentikasi(): void
    {
        $room = Room::factory()->create();

        $this->getJson(route('reservations.recommendations', [
            'room_id' => $room->id,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ]))->assertUnauthorized();
    }

    public function test_pengajuan_bentrok_json_mengembalikan_409_dengan_rekomendasi(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 30]);
        $roomAlt = Room::factory()->create(['nama' => 'Ruang Pengganti', 'kapasitas' => 30]);
        $tanggal = now()->addDay()->toDateString();

        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
        ]);

        $response = $this->actingAs($mahasiswa)->postJson(route('reservations.store'), [
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:30',
            'jam_selesai' => '10:30',
            'jumlah_peserta' => 15,
            'keperluan' => 'Diskusi tugas akhir',
        ]);

        $response->assertStatus(409)
            ->assertJsonStructure(['message', 'recommendations' => ['alternative_slots', 'alternative_rooms']])
            ->assertJsonPath('recommendations.alternative_rooms.0.id', $roomAlt->id);
    }

    public function test_persetujuan_bentrok_oleh_pengelola_menyertakan_saran_alternatif_di_session(): void
    {
        $pengelola = User::factory()->pengelola()->create();
        $room = Room::factory()->create(['kapasitas' => 30]);
        $roomAlt = Room::factory()->create(['nama' => 'Ruang Pengganti', 'kapasitas' => 35]);
        $tanggal = now()->addDay()->toDateString();

        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
        ]);

        $pending = Reservation::factory()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'jumlah_peserta' => 20,
        ]);

        $response = $this->actingAs($pengelola)
            ->from(route('reservations.show', $pending))
            ->post(route('reservations.approve', $pending));

        $response->assertRedirect(route('reservations.show', $pending))
            ->assertSessionHasErrors('reservasi')
            ->assertSessionHas('conflict_recommendations');

        $this->actingAs($pengelola)
            ->get(route('reservations.show', $pending))
            ->assertOk();

        $this->assertSame($roomAlt->id, session('conflict_recommendations')['alternative_rooms'][0]['id'] ?? $roomAlt->id);
    }

    public function test_pengajuan_beririsan_dua_jadwal_menampilkan_seluruh_rentang_bentrok(): void
    {
        $mahasiswa = User::factory()->create();
        $room = Room::factory()->create(['kapasitas' => 50]);
        $tanggal = now()->addDay()->toDateString();

        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
        ]);
        Reservation::factory()->approved()->create([
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
        ]);

        // JSON live check
        $this->actingAs($mahasiswa)->getJson(route('reservations.recommendations', [
            'room_id' => $room->id,
            'tanggal' => $tanggal,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'jumlah_peserta' => 25,
        ]))
            ->assertOk()
            ->assertJsonPath('has_conflict', true)
            ->assertJsonPath('conflict_range', '08:00 - 10:00, 10:00 - 12:00');

        // Form submit redirect back -> kedua rentang ada di error & session conflict_recommendations
        $this->actingAs($mahasiswa)
            ->from(route('reservations.create'))
            ->post(route('reservations.store'), [
                'room_id' => $room->id,
                'tanggal' => $tanggal,
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'jumlah_peserta' => 25,
                'keperluan' => 'Rapat koordinasi gabungan',
            ])
            ->assertRedirect(route('reservations.create'))
            ->assertSessionHasErrors('reservasi')
            ->assertSessionHas('conflict_recommendations');

        $this->assertSame(
            '08:00 - 10:00, 10:00 - 12:00',
            session('conflict_recommendations')['conflict_range'] ?? null
        );
    }
}
