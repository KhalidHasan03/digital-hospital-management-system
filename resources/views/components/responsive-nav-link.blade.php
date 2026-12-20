@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full border-l-4 border-brand-600 bg-brand-50 py-2 pe-4 ps-3 text-start text-base font-medium text-brand-800 transition duration-150 ease-in-out focus:border-brand-700 focus:bg-brand-100 focus:text-brand-900 focus:outline-none'
            : 'block w-full border-l-4 border-transparent py-2 pe-4 ps-3 text-start text-base font-medium text-ink-600 transition duration-150 ease-in-out hover:border-ink-300 hover:bg-slate-50 hover:text-ink-800 focus:border-ink-300 focus:bg-slate-50 focus:text-ink-800 focus:outline-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
