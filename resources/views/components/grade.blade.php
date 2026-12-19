@props(['grade' => null])

@php
    $cls = match ($grade) {
        'A+' => 'bg-emerald-100 text-emerald-800',
        'A' => 'bg-green-100 text-green-800',
        'B' => 'bg-blue-100 text-blue-800',
        'C' => 'bg-amber-100 text-amber-800',
        'D' => 'bg-red-100 text-red-800',
        default => 'bg-neutral-100 text-neutral-600',
    };
@endphp
<span class="badge {{ $cls }}">{{ $grade ?? '-' }}</span>
