<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold text-gray-800 leading-tight">Kelola Ruang</h2>
            <a href="{{ route('rooms.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition">
                Tambah Ruang
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('partials.alerts')

            {{-- Tampilan kartu untuk layar HP --}}
            <div class="space-y-3 md:hidden">
                @forelse ($rooms as $room)
                    <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold text-gray-900">{{ $room->nama }}</div>
                                <div class="text-xs text-gray-500">{{ $room->lokasi }}</div>
                            </div>
                            <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $room->is_active ? 'bg-green-100 text-green-800 border-green-200' : 'bg-gray-100 text-gray-700 border-gray-200' }}">
                                {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                        <div class="flex items-center gap-4 text-xs text-gray-600">
                            <span>Kapasitas: <strong class="text-gray-800">{{ $room->kapasitas }}</strong> orang</span>
                            <span>Reservasi: <strong class="text-gray-800">{{ $room->reservations_count }}</strong></span>
                        </div>
                        <div class="pt-2 border-t border-gray-100 flex items-center justify-end gap-4 text-sm">
                            <a href="{{ route('rooms.edit', $room) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ubah</a>
                            <form method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm('Hapus ruang ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-medium text-red-600 hover:text-red-800">Hapus</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg bg-white p-6 text-center text-sm text-gray-500 border border-gray-200">
                        Belum ada data ruang.
                    </div>
                @endforelse
            </div>

            {{-- Tampilan tabel untuk layar tablet/desktop --}}
            <div class="hidden md:block bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Nama Ruang</th>
                                <th class="px-6 py-3">Lokasi</th>
                                <th class="px-6 py-3">Kapasitas</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3">Jumlah Reservasi</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($rooms as $room)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ $room->nama }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-600">{{ $room->lokasi }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-700">{{ $room->kapasitas }} orang</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {{ $room->is_active ? 'bg-green-100 text-green-800 border-green-200' : 'bg-gray-100 text-gray-700 border-gray-200' }}">
                                            {{ $room->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-700">{{ $room->reservations_count }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-4">
                                            <a href="{{ route('rooms.edit', $room) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Ubah</a>
                                            <form method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm('Hapus ruang ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="font-medium text-red-600 hover:text-red-800">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                        Belum ada data ruang.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $rooms->links() }}</div>
        </div>
    </div>
</x-app-layout>
