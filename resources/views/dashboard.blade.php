<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Dasbor
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    {{ auth()->user()->isPengelola() ? 'Ringkasan seluruh pengajuan reservasi ruang kampus.' : 'Ringkasan pengajuan reservasi ruang milik Anda.' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('reservations.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700 transition">
                    Ajukan Reservasi
                </a>
                @if (auth()->user()->isPengelola())
                    <a href="{{ route('rooms.index') }}" class="inline-flex items-center rounded-md bg-white border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Kelola Ruang
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @php
                $pending = $counts[\App\Models\Reservation::STATUS_PENDING] ?? 0;
                $approved = $counts[\App\Models\Reservation::STATUS_APPROVED] ?? 0;
                $rejected = $counts[\App\Models\Reservation::STATUS_REJECTED] ?? 0;
                $cancelled = $counts[\App\Models\Reservation::STATUS_CANCELLED] ?? 0;
            @endphp

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-lg bg-white p-5 shadow-sm border border-yellow-200">
                    <p class="text-sm font-medium text-gray-500">Menunggu Persetujuan</p>
                    <p class="mt-2 text-3xl font-bold text-yellow-700">{{ $pending }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm border border-green-200">
                    <p class="text-sm font-medium text-gray-500">Disetujui</p>
                    <p class="mt-2 text-3xl font-bold text-green-700">{{ $approved }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm border border-red-200">
                    <p class="text-sm font-medium text-gray-500">Ditolak</p>
                    <p class="mt-2 text-3xl font-bold text-red-700">{{ $rejected }}</p>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                    <p class="text-sm font-medium text-gray-500">Dibatalkan</p>
                    <p class="mt-2 text-3xl font-bold text-gray-700">{{ $cancelled }}</p>
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Reservasi Terbaru</h3>
                    <a href="{{ route('reservations.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                        Lihat semua &rarr;
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm text-left">
                        <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-6 py-3">Tanggal &amp; Jam</th>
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
                            @forelse ($recentReservations as $r)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="font-medium text-gray-900">{{ $r->tanggal->format('d-m-Y') }}</div>
                                        <div class="text-xs text-gray-500">{{ $r->rentangWaktu() }}</div>
                                    </td>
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
                                    <td colspan="{{ auth()->user()->isPengelola() ? 6 : 5 }}" class="px-6 py-8 text-center text-gray-500">
                                        Belum ada data reservasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
