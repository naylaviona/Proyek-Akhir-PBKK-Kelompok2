<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold">Ubah Ruang</h2></x-slot>
    <div class="mx-auto max-w-2xl p-6">
        @include('partials.alerts')
        <form method="POST" action="{{ route('rooms.update', $room) }}">
            @csrf @method('PUT')
            @include('rooms._form')
        </form>
    </div>
</x-app-layout>
