@php $room = $room ?? null; @endphp

<div class="space-y-5">
    <div>
        <label for="nama" class="block text-sm font-medium text-gray-700">Nama Ruang</label>
        <input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $room?->nama) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <x-input-error :messages="$errors->get('nama')" class="mt-1" />
    </div>

    <div>
        <label for="lokasi" class="block text-sm font-medium text-gray-700">Lokasi</label>
        <input id="lokasi" name="lokasi" type="text" maxlength="150" value="{{ old('lokasi', $room?->lokasi) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <x-input-error :messages="$errors->get('lokasi')" class="mt-1" />
    </div>

    <div>
        <label for="kapasitas" class="block text-sm font-medium text-gray-700">Kapasitas</label>
        <input id="kapasitas" name="kapasitas" type="number" min="1" value="{{ old('kapasitas', $room?->kapasitas) }}" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
        <x-input-error :messages="$errors->get('kapasitas')" class="mt-1" />
    </div>

    <div>
        <label for="fasilitas" class="block text-sm font-medium text-gray-700">Fasilitas</label>
        <textarea id="fasilitas" name="fasilitas" rows="3" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('fasilitas', $room?->fasilitas) }}</textarea>
        <x-input-error :messages="$errors->get('fasilitas')" class="mt-1" />
    </div>

    <div>
        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $room?->is_active ?? true))>
            <span>Ruang aktif (dapat dipesan)</span>
        </label>
        <x-input-error :messages="$errors->get('is_active')" class="mt-1" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 pt-2 border-t border-gray-100">
        <a href="{{ route('rooms.index') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
            Batal
        </a>
        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition">
            Simpan
        </button>
    </div>
</div>
