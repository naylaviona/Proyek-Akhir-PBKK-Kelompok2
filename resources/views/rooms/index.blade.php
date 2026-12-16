<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Kelola Ruang</h2></x-slot>
    <div class="mx-auto max-w-5xl p-6">
        @include('partials.alerts')
        <a href="{{ route('rooms.create') }}" class="mb-4 inline-block rounded bg-indigo-600 px-4 py-2 text-white">Tambah ruang</a>
        <table class="w-full text-left text-sm">
            <thead><tr><th>Nama</th><th>Lokasi</th><th>Kapasitas</th><th>Status</th><th>Reservasi</th><th></th></tr></thead>
            <tbody>
            @foreach ($rooms as $room)
                <tr class="border-t">
                    <td>{{ $room->nama }}</td>
                    <td>{{ $room->lokasi }}</td>
                    <td>{{ $room->kapasitas }}</td>
                    <td>{{ $room->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>{{ $room->reservations_count }}</td>
                    <td class="flex gap-2 py-1">
                        <a href="{{ route('rooms.edit', $room) }}" class="text-indigo-600">Ubah</a>
                        <form method="POST" action="{{ route('rooms.destroy', $room) }}" onsubmit="return confirm('Hapus ruang ini?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $rooms->links() }}</div>
    </div>
</x-app-layout>
