<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'Sistem Reservasi Ruang Kampus') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-50 text-gray-900 font-sans antialiased">
        <div class="min-h-screen flex flex-col">
            <header class="bg-white border-b border-gray-200">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <x-application-logo class="h-8 w-auto fill-current text-indigo-600" />
                        <span class="font-semibold text-gray-900">Reservasi Ruang Kampus</span>
                    </div>

                    @if (Route::has('login'))
                        <nav class="flex items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 transition">
                                    Dasbor
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="rounded-md px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-900">
                                    Masuk
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 transition">
                                        Daftar
                                    </a>
                                @endif
                            @endauth
                        </nav>
                    @endif
                </div>
            </header>

            <main class="flex-1 flex items-center">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 lg:py-20 w-full">
                    <div class="grid gap-10 lg:grid-cols-2 lg:items-center">
                        <div>
                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 border border-indigo-100">
                                Layanan Peminjaman Ruang Kampus
                            </span>
                            <h1 class="mt-4 text-3xl sm:text-4xl font-bold tracking-tight text-gray-900">
                                Sistem Reservasi Ruang Kampus
                            </h1>
                            <p class="mt-4 text-base text-gray-600 leading-relaxed">
                                Ajukan peminjaman ruang kelas, laboratorium, atau aula secara daring dengan pengecekan bentrok jadwal otomatis dan pelacakan status persetujuan yang transparan.
                            </p>

                            <div class="mt-8 flex flex-wrap gap-3">
                                @auth
                                    <a href="{{ route('reservations.create') }}" class="rounded-md bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                                        Ajukan Reservasi
                                    </a>
                                    <a href="{{ route('reservations.index') }}" class="rounded-md bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 border border-gray-300 hover:bg-gray-50 transition">
                                        Lihat Daftar Reservasi
                                    </a>
                                @else
                                    <a href="{{ route('login') }}" class="rounded-md bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 transition">
                                        Masuk Sekarang
                                    </a>
                                    @if (Route::has('register'))
                                        <a href="{{ route('register') }}" class="rounded-md bg-white px-5 py-2.5 text-sm font-semibold text-gray-700 border border-gray-300 hover:bg-gray-50 transition">
                                            Daftar Akun Mahasiswa
                                        </a>
                                    @endif
                                @endauth
                            </div>
                        </div>

                        <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6 sm:p-8 space-y-5">
                            <h2 class="text-lg font-semibold text-gray-900">Ketentuan Peminjaman Ruang</h2>
                            <ul class="space-y-4 text-sm text-gray-600">
                                <li class="flex items-start gap-3">
                                    <span class="mt-0.5 h-2 w-2 rounded-full bg-indigo-600 shrink-0"></span>
                                    <span><strong class="text-gray-900">Jam Operasional:</strong> Pemesanan dibuka pukul 07:00 hingga 20:00 WIB dengan durasi maksimal 4 jam per pengajuan.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="mt-0.5 h-2 w-2 rounded-full bg-indigo-600 shrink-0"></span>
                                    <span><strong class="text-gray-900">Bebas Bentrok Otomatis:</strong> Sistem otomatis menolak jadwal yang beririsan dengan reservasi yang sudah disetujui.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="mt-0.5 h-2 w-2 rounded-full bg-indigo-600 shrink-0"></span>
                                    <span><strong class="text-gray-900">Sesuai Kapasitas:</strong> Jumlah peserta tidak boleh melebihi kapasitas ruang yang dipilih.</span>
                                </li>
                                <li class="flex items-start gap-3">
                                    <span class="mt-0.5 h-2 w-2 rounded-full bg-indigo-600 shrink-0"></span>
                                    <span><strong class="text-gray-900">Persetujuan Transparan:</strong> Pantau status pengajuan (menunggu, disetujui, ditolak, atau dibatalkan) beserta catatan pengelola.</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </main>

            <footer class="bg-white border-t border-gray-200 py-4 text-center text-xs text-gray-500">
                &copy; {{ date('Y') }} Sistem Reservasi Ruang Kampus
            </footer>
        </div>
    </body>
</html>
