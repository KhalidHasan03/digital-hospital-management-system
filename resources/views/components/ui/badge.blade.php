@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-ink-100 text-ink-700',
        'success' => 'bg-success/10 text-success',
        'warning' => 'bg-warning/10 text-warning',
        'danger' => 'bg-danger/10 text-danger',
        'info' => 'bg-info/10 text-info',
        'brand' => 'bg-brand-50 text-brand-800',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold', $tones[$tone] ?? $tones['neutral']]) }}>{{ $slot }}</span>
