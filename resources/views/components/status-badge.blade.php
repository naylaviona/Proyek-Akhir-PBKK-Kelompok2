@props(['reservation'])

@php
    $classes = match ($reservation->status) {
        \App\Models\Reservation::STATUS_PENDING => 'bg-yellow-100 text-yellow-800 border-yellow-200',
        \App\Models\Reservation::STATUS_APPROVED => 'bg-green-100 text-green-800 border-green-200',
        \App\Models\Reservation::STATUS_REJECTED => 'bg-red-100 text-red-800 border-red-200',
        \App\Models\Reservation::STATUS_CANCELLED => 'bg-gray-100 text-gray-700 border-gray-200',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium {$classes}"]) }}>
    {{ $reservation->statusLabel() }}
</span>
