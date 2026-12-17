<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="text-xl font-semibold text-gray-800 leading-tight">Detail Reservasi</h2>
            <x-status-badge :reservation="$reservation" />
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-6">
            @include('partials.alerts')

            <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">{{ $reservation->room->nama }}</h3>
                    <span class="text-xs text-gray-500">{{ $reservation->room->lokasi }} &middot; Kapasitas {{ $reservation->room->kapasitas }} orang</span>
                </div>

                <dl class="divide-y divide-gray-100 px-6">
                    <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="text-sm font-medium text-gray-500">Pemohon</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">{{ $reservation->user->name }}</dd>
                    </div>
                    <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="text-sm font-medium text-gray-500">Tanggal &amp; Jam</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">
                            {{ $reservation->tanggal->format('d-m-Y') }}, {{ $reservation->rentangWaktu() }} WIB
                        </dd>
                    </div>
                    <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="text-sm font-medium text-gray-500">Jumlah Peserta</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">{{ $reservation->jumlah_peserta }} orang</dd>
                    </div>
                    <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="text-sm font-medium text-gray-500">Keperluan</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">{{ $reservation->keperluan }}</dd>
                    </div>
                    <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                        <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">
                            <x-status-badge :reservation="$reservation" />
                        </dd>
                    </div>
                    @if ($reservation->catatan_pengelola)
                        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="text-sm font-medium text-gray-500">Catatan Pengelola</dt>
                            <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">{{ $reservation->catatan_pengelola }}</dd>
                        </div>
                    @endif
                    @if ($reservation->approver)
                        <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                            <dt class="text-sm font-medium text-gray-500">Diproses Oleh</dt>
                            <dd class="mt-1 text-sm text-gray-900 sm:col-span-2 sm:mt-0">
                                {{ $reservation->approver->name }}
                                @if ($reservation->approved_at)
                                    <span class="text-xs text-gray-500">({{ $reservation->approved_at->format('d-m-Y H:i') }})</span>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>

                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex flex-wrap items-center gap-3">
                    <a href="{{ route('reservations.index') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition">
                        Kembali
                    </a>

                    @can('update', $reservation)
                        <a href="{{ route('reservations.edit', $reservation) }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 transition">
                            Ubah
                        </a>
                    @endcan

                    @can('cancel', $reservation)
                        <form method="POST" action="{{ route('reservations.destroy', $reservation) }}" onsubmit="return confirm('Batalkan reservasi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-md border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 transition">
                                Batalkan
                            </button>
                        </form>
                    @endcan
                </div>
            </div>

            @can('process', $reservation)
                <div class="bg-white shadow-sm rounded-lg border border-gray-200 p-6 space-y-6">
                    <h3 class="text-base font-semibold text-gray-900">Tinjauan Pengelola</h3>

                    @if (session('conflict_recommendations'))
                        @php($rec = session('conflict_recommendations'))
                        <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950 space-y-2">
                            <p class="font-semibold">Saran Alternatif untuk Disampaikan ke Pemohon (bila ditolak karena bentrok):</p>
                            @if (! empty($rec['alternative_slots']))
                                <p>
                                    <span class="font-medium">Slot kosong di ruang sama:</span>
                                    {{ collect($rec['alternative_slots'])->pluck('label')->implode(', ') }}
                                </p>
                            @endif
                            @if (! empty($rec['alternative_rooms']))
                                <p>
                                    <span class="font-medium">Ruang alternatif tersedia:</span>
                                    {{ collect($rec['alternative_rooms'])->map(fn ($r) => $r['nama'].' (kap. '.$r['kapasitas'].')')->implode(', ') }}
                                </p>
                            @endif
                        </div>
                    @endif

                    <div class="grid gap-6 md:grid-cols-2">
                        <form method="POST" action="{{ route('reservations.approve', $reservation) }}" class="rounded-lg border border-green-200 bg-green-50/40 p-4 space-y-3">
                            @csrf
                            <label for="approve_note" class="block text-sm font-medium text-gray-800">Catatan Persetujuan (Opsional)</label>
                            <textarea id="approve_note" name="catatan_pengelola" rows="3" placeholder="Tambahkan catatan jika diperlukan" class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-green-500 focus:ring-green-500"></textarea>
                            <button type="submit" class="w-full rounded-md bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 transition">
                                Setujui Reservasi
                            </button>
                        </form>

                        <form method="POST" action="{{ route('reservations.reject', $reservation) }}" class="rounded-lg border border-red-200 bg-red-50/40 p-4 space-y-3">
                            @csrf
                            <label for="reject_note" class="block text-sm font-medium text-gray-800">Alasan Penolakan <span class="text-red-600">*</span></label>
                            <textarea id="reject_note" name="catatan_pengelola" rows="3" minlength="5" maxlength="500" placeholder="Wajib diisi, minimal 5 karakter" class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-red-500 focus:ring-red-500" required>{{ old('catatan_pengelola') }}</textarea>
                            <p class="text-xs text-gray-500">Minimal 5 karakter.</p>
                            <x-input-error :messages="$errors->get('catatan_pengelola')" class="mt-1" />
                            <button type="submit" class="w-full rounded-md bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 transition">
                                Tolak Reservasi
                            </button>
                        </form>
                    </div>
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>
