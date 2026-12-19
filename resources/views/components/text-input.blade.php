@props(['disabled' => false])

@php
    $fieldName = $attributes->get('name');
    $invalid = $attributes->get('aria-invalid') === 'true' || ($fieldName && $errors->has($fieldName));
    $fieldClasses = $invalid
        ? 'rounded-lg border-danger bg-white text-ink-900 shadow-none focus:border-danger focus:ring-danger/30'
        : 'rounded-lg border-ink-200 bg-white text-ink-900 shadow-none placeholder:text-ink-400 focus:border-brand-500 focus:ring-brand-500/30';
@endphp

<input @disabled($disabled) @if($invalid) aria-invalid="true" @endif {{ $attributes->merge(['class' => $fieldClasses]) }}>
