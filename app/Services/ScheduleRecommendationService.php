<?php

namespace App\Services;

use App\Http\Requests\ReservationRequest;
use App\Models\Reservation;
use App\Models\Room;

/**
 * Menghitung rekomendasi slot waktu kosong terdekat pada ruang yang sama
 * serta ruang alternatif yang tersedia dengan kapasitas paling sesuai (best-fit).
 */
class ScheduleRecommendationService
{
    public const JAM_BUKA = ReservationRequest::JAM_BUKA;
    public const JAM_TUTUP = ReservationRequest::JAM_TUTUP;

    /**
     * Menghasilkan rekomendasi slot waktu dan ruang alternatif untuk pengajuan bentrok.
     *
     * @return array{
     *     alternative_slots: array<int, array{jam_mulai: string, jam_selesai: string, label: string, selisih_menit: int}>,
     *     alternative_rooms: array<int, array{id: int, nama: string, lokasi: string, kapasitas: int, fasilitas: ?string}>
     * }
     */
    public function recommend(
        int $roomId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        int $jumlahPeserta = 1,
        ?int $ignoreId = null
    ): array {
        return [
            'alternative_slots' => $this->findAlternativeSlots($roomId, $tanggal, $jamMulai, $jamSelesai, $ignoreId),
            'alternative_rooms' => $this->findAlternativeRooms($roomId, $tanggal, $jamMulai, $jamSelesai, $jumlahPeserta, $ignoreId),
        ];
    }

    /**
     * Mencari maksimal 3 slot kosong terdekat dengan durasi yang sama pada ruang & tanggal terpilih.
     *
     * @return array<int, array{jam_mulai: string, jam_selesai: string, label: string, selisih_menit: int}>
     */
    public function findAlternativeSlots(
        int $roomId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $ignoreId = null,
        int $limit = 3
    ): array {
        $startMin = $this->toMinutes($jamMulai);
        $endMin = $this->toMinutes($jamSelesai);
        $durasi = $endMin - $startMin;

        if ($durasi <= 0 || $durasi > ReservationRequest::MAKS_DURASI_MENIT) {
            return [];
        }

        $dayStart = $this->toMinutes(self::JAM_BUKA);
        $dayEnd = $this->toMinutes(self::JAM_TUTUP);

        if ($tanggal === now()->toDateString()) {
            $nowMinutes = ((int) now()->format('H')) * 60 + (int) now()->format('i');
            $nextStep = (int) (floor($nowMinutes / 30) + 1) * 30;
            $dayStart = max($dayStart, $nextStep);
        }

        if ($dayStart + $durasi > $dayEnd) {
            return [];
        }

        $busyIntervals = Reservation::query()
            ->where('room_id', $roomId)
            ->whereDate('tanggal', $tanggal)
            ->where('status', Reservation::STATUS_APPROVED)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->orderBy('jam_mulai')
            ->get(['jam_mulai', 'jam_selesai'])
            ->map(function (Reservation $r) use ($dayStart, $dayEnd) {
                return [
                    max($dayStart, $this->toMinutes($r->jam_mulai)),
                    min($dayEnd, $this->toMinutes($r->jam_selesai)),
                ];
            })
            ->filter(fn (array $pair) => $pair[0] < $pair[1])
            ->values()
            ->all();

        $mergedBusy = [];
        foreach ($busyIntervals as [$bStart, $bEnd]) {
            if (empty($mergedBusy) || $bStart > $mergedBusy[array_key_last($mergedBusy)][1]) {
                $mergedBusy[] = [$bStart, $bEnd];
            } else {
                $lastIdx = array_key_last($mergedBusy);
                $mergedBusy[$lastIdx][1] = max($mergedBusy[$lastIdx][1], $bEnd);
            }
        }

        $freeGaps = [];
        $cursor = $dayStart;
        foreach ($mergedBusy as [$bStart, $bEnd]) {
            if ($bStart > $cursor) {
                $freeGaps[] = [$cursor, $bStart];
            }
            $cursor = max($cursor, $bEnd);
        }
        if ($cursor < $dayEnd) {
            $freeGaps[] = [$cursor, $dayEnd];
        }

        $candidates = [];
        foreach ($freeGaps as [$gapStart, $gapEnd]) {
            if (($gapEnd - $gapStart) < $durasi) {
                continue;
            }

            $candStart = max($gapStart, min($startMin, $gapEnd - $durasi));
            $candEnd = $candStart + $durasi;
            $mulaiStr = $this->fromMinutes($candStart);
            $selesaiStr = $this->fromMinutes($candEnd);

            $candidates[] = [
                'jam_mulai' => $mulaiStr,
                'jam_selesai' => $selesaiStr,
                'label' => $mulaiStr.' - '.$selesaiStr,
                'selisih_menit' => abs($candStart - $startMin),
            ];
        }

        usort($candidates, function (array $a, array $b) {
            return $a['selisih_menit'] <=> $b['selisih_menit']
                ?: strcmp($a['jam_mulai'], $b['jam_mulai']);
        });

        return array_slice($candidates, 0, $limit);
    }

    /**
     * Mencari maksimal 3 ruang aktif alternatif pada jam yang sama yang tidak bentrok,
     * diurutkan berdasarkan kapasitas paling mendekati kebutuhan peserta (best-fit).
     *
     * @return array<int, array{id: int, nama: string, lokasi: string, kapasitas: int, fasilitas: ?string}>
     */
    public function findAlternativeRooms(
        int $excludeRoomId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        int $jumlahPeserta = 1,
        ?int $ignoreId = null,
        int $limit = 3
    ): array {
        $mulai = $this->normalizeTime($jamMulai);
        $selesai = $this->normalizeTime($jamSelesai);
        $minCapacity = max(1, $jumlahPeserta);

        return Room::query()
            ->where('is_active', true)
            ->where('id', '!=', $excludeRoomId)
            ->where('kapasitas', '>=', $minCapacity)
            ->whereDoesntHave('reservations', function ($query) use ($tanggal, $mulai, $selesai, $ignoreId) {
                $query->whereDate('tanggal', $tanggal)
                    ->where('status', Reservation::STATUS_APPROVED)
                    ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                    ->where('jam_mulai', '<', $selesai)
                    ->where('jam_selesai', '>', $mulai);
            })
            ->orderBy('kapasitas')
            ->orderBy('nama')
            ->limit($limit)
            ->get(['id', 'nama', 'lokasi', 'kapasitas', 'fasilitas'])
            ->map(fn (Room $room) => [
                'id' => $room->id,
                'nama' => $room->nama,
                'lokasi' => $room->lokasi,
                'kapasitas' => (int) $room->kapasitas,
                'fasilitas' => $room->fasilitas,
            ])
            ->all();
    }

    private function toMinutes(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return ($hour * 60) + $minute;
    }

    private function fromMinutes(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    private function normalizeTime(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }
}
