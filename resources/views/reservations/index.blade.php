<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold text-gray-800 leading-tight">Reservasi Ruang</h2>
            <a href="{{ route('reservations.create') }}" class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition">
                Ajukan Reservasi
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @include('partials.alerts')

            @php
                $statusLabels = [
                    \App\Models\Reservation::STATUS_PENDING => 'Menunggu persetujuan',
                    \App\Models\Reservation::STATUS_APPROVED => 'Disetujui',
                    \App\Models\Reservation::STATUS_REJECTED => 'Ditolak',
                    \App\Models\Reservation::STATUS_CANCELLED => 'Dibatalkan',
                ];
            @endphp

            <div class="mb-6 bg-white p-4 rounded-lg border border-gray-200 shadow-sm flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    <label for="filter-status" class="text-sm font-medium text-gray-700">Status:</label>
                    <select id="filter-status" name="status" class="rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Reservation::STATUSES as $s)
                            <option value="{{ $s }}" @selected(request('status') === $s)>{{ $statusLabels[$s] ?? $s }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="rounded-md bg-gray-800 px-3.5 py-2 text-sm font-medium text-white hover:bg-gray-700 transition">
                        Filter
                    </button>
                    @if (request('status'))
                        <a href="{{ route('reservations.index') }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-600 hover:bg-gray-50 transition">
                            Reset
                        </a>
                    @endif
                </form>
                <p class="text-xs text-gray-500">
                    Menampilkan {{ $reservations->count() }} dari {{ $reservations->total() }} reservasi
                </p>
            </div>

            {{-- Tampilan kartu untuk layar HP --}}
            <div class="space-y-3 md:hidden">
                @forelse ($reservations as $r)
                    <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="font-semibold text-gray-900">{{ $r->room->nama }}</div>
                                <div class="text-xs text-gray-500">{{ $r->tanggal->format('d-m-Y') }} &middot; {{ $r->rentangWaktu() }}</div>
                            </div>
                            <x-status-badge :reservation="$r" />
                        </div>
                        @if (auth()->user()->isPengelola())
                            <div class="text-xs text-gray-600">Pemohon: <span class="font-medium text-gray-800">{{ $r->user->name }}</span></div>
                        @endif
                        <p class="text-sm text-gray-700">{{ $r->keperluan }}</p>
                        <div class="pt-2 border-t border-gray-100 flex justify-end">
                            <a href="{{ route('reservations.show', $r) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                                Lihat Detail &rarr;
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="rounded-lg bg-white p-6 text-center text-sm text-gray-500 border border-gray-200">
                        Belum ada reservasi.
                    </div>
                @endforelse
            </div>

            {{-- Tampilan tabel untuk layar tablet/desktop --}}
            <div class="hidden md:block bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-left text-sm">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Tanggal</th>
                                <th class="px-6 py-3">Jam</th>
                                <th class="px-6 py-3">Ruang</th>
                                @if (auth()->user()->isPengelola())
                                    <th class="px-6 py-3">Pemohon</th>
                                @endif
                                <th class="px-6 py-3">Keperluan</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($reservations as $r)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900">{{ $r->tanggal->format('d-m-Y') }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-600">{{ $r->rentangWaktu() }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap text-gray-800">{{ $r->room->nama }}</td>
                                    @if (auth()->user()->isPengelola())
                                        <td class="px-6 py-4 whitespace-nowrap text-gray-700">{{ $r->user->name }}</td>
                                    @endif
                                    <td class="px-6 py-4 text-gray-700 max-w-xs truncate">{{ $r->keperluan }}</td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <x-status-badge :reservation="$r" />
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right">
                                        <a href="{{ route('reservations.show', $r) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Detail</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ auth()->user()->isPengelola() ? 7 : 6 }}" class="px-6 py-8 text-center text-gray-500">
                                        Belum ada reservasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $reservations->links() }}</div>
        </div>
    </div>
</x-app-layout>
