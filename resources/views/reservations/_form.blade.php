@php
    $reservation = $reservation ?? null;
    $approvedSchedules = $approvedSchedules ?? [];
    $selectedRoomId = (string) old('room_id', $reservation?->room_id ?? '');
    $selectedDate = (string) old('tanggal', $reservation?->tanggal?->toDateString() ?? '');
    $roomCapacities = $rooms->pluck('kapasitas', 'id');
@endphp

<div
    class="space-y-5"
    x-data="{
        roomId: @js($selectedRoomId),
        tanggal: @js($selectedDate),
        schedules: @js($approvedSchedules),
        capacities: @js($roomCapacities),
        get slots() {
            if (!this.roomId || !this.tanggal) return [];
            return this.schedules[this.roomId + '|' + this.tanggal] || [];
        },
        get selectedCapacity() {
            return this.roomId ? (this.capacities[this.roomId] ?? null) : null;
        }
    }"
>
    <div>
        <label for="room_id" class="block text-sm font-medium text-gray-700">Ruang</label>
        <select id="room_id" name="room_id" x-model="roomId" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">-- pilih ruang --</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected($selectedRoomId === (string) $room->id)>
                    {{ $room->nama }} (kapasitas {{ $room->kapasitas }} orang)
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('room_id')" class="mt-1" />
    </div>

    <div>
        <label for="tanggal" class="block text-sm font-medium text-gray-700">Tanggal</label>
        <input id="tanggal" name="tanggal" type="date" x-model="tanggal" min="{{ now()->toDateString() }}" value="{{ $selectedDate }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <x-input-error :messages="$errors->get('tanggal')" class="mt-1" />
    </div>

    <div x-show="roomId && tanggal" x-cloak class="rounded-md border border-blue-200 bg-blue-50 p-3 text-xs text-blue-800">
        <p class="font-medium">Jadwal sudah disetujui pada ruang &amp; tanggal terpilih:</p>
        <template x-if="slots.length > 0">
            <div class="mt-1.5 flex flex-wrap gap-1.5">
                <template x-for="slot in slots" :key="slot">
                    <span class="inline-flex items-center rounded bg-white px-2 py-0.5 font-medium text-blue-900 border border-blue-200" x-text="slot"></span>
                </template>
            </div>
        </template>
        <template x-if="slots.length === 0">
            <p class="mt-1 text-blue-700">Belum ada jadwal yang terisi pada tanggal ini.</p>
        </template>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="jam_mulai" class="block text-sm font-medium text-gray-700">Jam Mulai</label>
            <input id="jam_mulai" name="jam_mulai" type="time" min="07:00" max="20:00" value="{{ old('jam_mulai', $reservation ? substr($reservation->jam_mulai, 0, 5) : '') }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <p class="mt-1 text-xs text-gray-500">Jam operasional: 07:00 - 20:00 WIB.</p>
            <x-input-error :messages="$errors->get('jam_mulai')" class="mt-1" />
        </div>
        <div>
            <label for="jam_selesai" class="block text-sm font-medium text-gray-700">Jam Selesai</label>
            <input id="jam_selesai" name="jam_selesai" type="time" min="07:00" max="20:00" value="{{ old('jam_selesai', $reservation ? substr($reservation->jam_selesai, 0, 5) : '') }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <p class="mt-1 text-xs text-gray-500">Durasi maksimal 4 jam.</p>
            <x-input-error :messages="$errors->get('jam_selesai')" class="mt-1" />
        </div>
    </div>

    <div>
        <label for="jumlah_peserta" class="block text-sm font-medium text-gray-700">Jumlah Peserta</label>
        <input id="jumlah_peserta" name="jumlah_peserta" type="number" min="1" x-bind:max="selectedCapacity" value="{{ old('jumlah_peserta', $reservation?->jumlah_peserta) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <p x-show="selectedCapacity" x-cloak class="mt-1 text-xs text-gray-500">
            Maksimal <span x-text="selectedCapacity"></span> peserta sesuai kapasitas ruang.
        </p>
        <x-input-error :messages="$errors->get('jumlah_peserta')" class="mt-1" />
    </div>

    <div>
        <label for="keperluan" class="block text-sm font-medium text-gray-700">Keperluan</label>
        <input id="keperluan" name="keperluan" type="text" maxlength="255" value="{{ old('keperluan', $reservation?->keperluan) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <x-input-error :messages="$errors->get('keperluan')" class="mt-1" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-gray-100">
        <a href="{{ $reservation ? route('reservations.show', $reservation) : route('reservations.index') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
            Batal
        </a>
        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition">
            Simpan
        </button>
    </div>
</div>
