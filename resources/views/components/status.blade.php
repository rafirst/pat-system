@props(['evaluation'])

@php
    $cls = match ($evaluation->status) {
        'final' => 'bg-green-100 text-green-800',
        'submitted' => 'bg-blue-100 text-blue-800',
        'returned' => 'bg-red-100 text-red-800',
        default => 'bg-neutral-100 text-neutral-700',
    };
@endphp
<span class="badge {{ $cls }}">{{ $evaluation->statusLabel() }}</span>
