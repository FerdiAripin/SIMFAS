@props(['status', 'label'])

@php
    $colors = [
        'approved' => 'bg-green-100 text-green-800',
        'completed' => 'bg-green-100 text-green-800',
        'pending' => 'bg-yellow-100 text-yellow-800',
        'in_use' => 'bg-blue-100 text-blue-800',
        'rejected' => 'bg-red-100 text-red-800',
        'cancelled' => 'bg-gray-200 text-gray-700',
    ];
@endphp

<span class="px-2 py-1 text-xs rounded-full whitespace-nowrap {{ $colors[$status] ?? 'bg-gray-200 text-gray-700' }}">{{ $label }}</span>
