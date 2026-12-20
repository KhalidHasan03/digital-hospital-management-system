@props(['status' => null, 'label' => null])

@php
    $key = strtolower(trim((string) ($status ?? $label ?? '')));
    $tone = match (true) {
        in_array($key, ['approved', 'available', 'active', 'paid', 'completed', 'done', 'confirmed', 'present', 'success', 'income', 'issued'], true) => 'ui-pill-success',
        in_array($key, ['warning', 'pending', 'scheduled', 'partial', 'partially_paid', 'expiring', 'late', 'half_day', 'leave', 'draft'], true) => 'ui-pill-warning',
        in_array($key, ['critical', 'overdue', 'occupied', 'expense', 'cancelled', 'canceled', 'inactive', 'deceased', 'dead', 'void', 'absent', 'failed', 'rejected'], true) => 'ui-pill-danger',
        in_array($key, ['info', 'cash', 'card', 'transfer', 'upi', 'bank', 'id', 'new'], true) => 'ui-pill-info',
        default => 'ui-pill-neutral',
    };
    $text = $label ?? ($status ?? 'Unknown');
@endphp

<span {{ $attributes->class(['ui-pill', $tone]) }}>{{ $text }}</span>
