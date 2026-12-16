<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Reservasi Ruang</h2></x-slot>
    <div class="mx-auto max-w-6xl p-6">
        @include('partials.alerts')
        <div class="mb-4 flex items-center justify-between">
            <form method="GET" class="flex gap-2">
                <select name="status" class="rounded border-gray-300">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\Reservation::STATUSES as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                <button class="rounded border px-3">Filter</button>
            </form>
            <a href="{{ route('reservations.create') }}" class="rounded bg-indigo-600 px-4 py-2 text-white">Ajukan reservasi</a>
        </div>
        <table class="w-full text-left text-sm">
            <thead><tr><th>Tanggal</th><th>Jam</th><th>Ruang</th>@if (auth()->user()->isPengelola())<th>Pemohon</th>@endif<th>Keperluan</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($reservations as $r)
                <tr class="border-t">
                    <td>{{ $r->tanggal->format('d-m-Y') }}</td>
                    <td>{{ $r->rentangWaktu() }}</td>
                    <td>{{ $r->room->nama }}</td>
                    @if (auth()->user()->isPengelola())<td>{{ $r->user->name }}</td>@endif
                    <td>{{ $r->keperluan }}</td>
                    <td>{{ $r->statusLabel() }}</td>
                    <td><a href="{{ route('reservations.show', $r) }}" class="text-indigo-600">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-4 text-center text-gray-500">Belum ada reservasi.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div class="mt-4">{{ $reservations->links() }}</div>
    </div>
</x-app-layout>
