<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Detail Reservasi</h2></x-slot>
    <div class="mx-auto max-w-2xl p-6">
        @include('partials.alerts')
        <dl class="space-y-2">
            <div><dt class="font-medium">Ruang</dt><dd>{{ $reservation->room->nama }}</dd></div>
            <div><dt class="font-medium">Pemohon</dt><dd>{{ $reservation->user->name }}</dd></div>
            <div><dt class="font-medium">Waktu</dt><dd>{{ $reservation->tanggal->format('d-m-Y') }}, {{ $reservation->rentangWaktu() }}</dd></div>
            <div><dt class="font-medium">Jumlah peserta</dt><dd>{{ $reservation->jumlah_peserta }}</dd></div>
            <div><dt class="font-medium">Keperluan</dt><dd>{{ $reservation->keperluan }}</dd></div>
            <div><dt class="font-medium">Status</dt><dd>{{ $reservation->statusLabel() }}</dd></div>
            @if ($reservation->catatan_pengelola)
                <div><dt class="font-medium">Catatan pengelola</dt><dd>{{ $reservation->catatan_pengelola }}</dd></div>
            @endif
            @if ($reservation->approver)
                <div><dt class="font-medium">Diproses oleh</dt><dd>{{ $reservation->approver->name }}</dd></div>
            @endif
        </dl>

        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('reservations.index') }}" class="rounded border px-4 py-2">Kembali</a>

            @can('update', $reservation)
                <a href="{{ route('reservations.edit', $reservation) }}" class="rounded border px-4 py-2">Ubah</a>
            @endcan

            @can('cancel', $reservation)
                <form method="POST" action="{{ route('reservations.destroy', $reservation) }}" onsubmit="return confirm('Batalkan reservasi ini?')">
                    @csrf @method('DELETE')
                    <button class="rounded border border-red-600 px-4 py-2 text-red-600">Batalkan</button>
                </form>
            @endcan
        </div>

        @can('process', $reservation)
            <div class="mt-8 grid gap-4 border-t pt-6">
                <form method="POST" action="{{ route('reservations.approve', $reservation) }}" class="space-y-2">
                    @csrf
                    <textarea name="catatan_pengelola" rows="2" placeholder="Catatan (opsional)" class="w-full rounded border-gray-300"></textarea>
                    <button class="rounded bg-green-600 px-4 py-2 text-white">Setujui</button>
                </form>
                <form method="POST" action="{{ route('reservations.reject', $reservation) }}" class="space-y-2">
                    @csrf
                    <textarea name="catatan_pengelola" rows="2" placeholder="Alasan penolakan (wajib)" class="w-full rounded border-gray-300" required></textarea>
                    <button class="rounded bg-red-600 px-4 py-2 text-white">Tolak</button>
                </form>
            </div>
        @endcan
    </div>
</x-app-layout>
