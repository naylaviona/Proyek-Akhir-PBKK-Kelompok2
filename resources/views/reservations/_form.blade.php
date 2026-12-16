@php $reservation = $reservation ?? null; @endphp
<div class="space-y-4">
    <div>
        <label for="room_id" class="block text-sm font-medium">Ruang</label>
        <select id="room_id" name="room_id" class="w-full rounded border-gray-300" required>
            <option value="">-- pilih ruang --</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}" @selected(old('room_id', $reservation?->room_id) == $room->id)>
                    {{ $room->nama }} (kapasitas {{ $room->kapasitas }})
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="tanggal" class="block text-sm font-medium">Tanggal</label>
        <input id="tanggal" name="tanggal" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal', $reservation?->tanggal?->toDateString()) }}" class="w-full rounded border-gray-300" required>
    </div>
    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="jam_mulai" class="block text-sm font-medium">Jam mulai</label>
            <input id="jam_mulai" name="jam_mulai" type="time" value="{{ old('jam_mulai', $reservation ? substr($reservation->jam_mulai, 0, 5) : '') }}" class="w-full rounded border-gray-300" required>
        </div>
        <div>
            <label for="jam_selesai" class="block text-sm font-medium">Jam selesai</label>
            <input id="jam_selesai" name="jam_selesai" type="time" value="{{ old('jam_selesai', $reservation ? substr($reservation->jam_selesai, 0, 5) : '') }}" class="w-full rounded border-gray-300" required>
        </div>
    </div>
    <div>
        <label for="jumlah_peserta" class="block text-sm font-medium">Jumlah peserta</label>
        <input id="jumlah_peserta" name="jumlah_peserta" type="number" min="1" value="{{ old('jumlah_peserta', $reservation?->jumlah_peserta) }}" class="w-full rounded border-gray-300" required>
    </div>
    <div>
        <label for="keperluan" class="block text-sm font-medium">Keperluan</label>
        <input id="keperluan" name="keperluan" type="text" value="{{ old('keperluan', $reservation?->keperluan) }}" class="w-full rounded border-gray-300" required>
    </div>
    <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-white">Simpan</button>
</div>
