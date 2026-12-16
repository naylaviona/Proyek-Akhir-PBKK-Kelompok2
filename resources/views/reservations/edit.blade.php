<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Ubah Reservasi</h2></x-slot>
    <div class="mx-auto max-w-2xl p-6">
        @include('partials.alerts')
        <form method="POST" action="{{ route('reservations.update', $reservation) }}">
            @csrf @method('PUT')
            @include('reservations._form')
        </form>
    </div>
</x-app-layout>
