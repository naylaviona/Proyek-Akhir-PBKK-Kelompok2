@if (session('success'))
    <div role="alert" class="mb-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800">
        {{ session('success') }}
    </div>
@endif

@if ($errors->hasAny(['reservasi', 'ruang']))
    <div
        role="alert"
        x-data="{ dismissed: false }"
        x-show="!dismissed"
        @reservation-conflict-resolved.window="dismissed = true"
        class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"
    >
        <ul class="list-disc space-y-1 pl-5">
            @foreach ($errors->get('reservasi') as $error)
                <li>{{ $error }}</li>
            @endforeach
            @foreach ($errors->get('ruang') as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@elseif ($errors->any())
    <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
        <p class="font-medium">Terdapat kesalahan pada input Anda. Silakan periksa kembali kolom di bawah.</p>
    </div>
@endif
