@php $room = $room ?? null; @endphp
<div class="space-y-4">
    <div>
        <label for="nama" class="block text-sm font-medium">Nama ruang</label>
        <input id="nama" name="nama" type="text" value="{{ old('nama', $room?->nama) }}" class="w-full rounded border-gray-300" required>
    </div>
    <div>
        <label for="lokasi" class="block text-sm font-medium">Lokasi</label>
        <input id="lokasi" name="lokasi" type="text" value="{{ old('lokasi', $room?->lokasi) }}" class="w-full rounded border-gray-300" required>
    </div>
    <div>
        <label for="kapasitas" class="block text-sm font-medium">Kapasitas</label>
        <input id="kapasitas" name="kapasitas" type="number" min="1" value="{{ old('kapasitas', $room?->kapasitas) }}" class="w-full rounded border-gray-300" required>
    </div>
    <div>
        <label for="fasilitas" class="block text-sm font-medium">Fasilitas</label>
        <textarea id="fasilitas" name="fasilitas" rows="3" class="w-full rounded border-gray-300">{{ old('fasilitas', $room?->fasilitas) }}</textarea>
    </div>
    <label class="flex items-center gap-2">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $room?->is_active ?? true))>
        <span>Ruang aktif (dapat dipesan)</span>
    </label>
    <button type="submit" class="rounded bg-indigo-600 px-4 py-2 text-white">Simpan</button>
</div>
