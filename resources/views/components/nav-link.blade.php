@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center border-b-2 border-brand-600 px-1 pt-1 text-sm font-medium leading-5 text-ink-900 transition duration-150 ease-in-out focus:border-brand-700 focus:outline-none'
            : 'inline-flex items-center border-b-2 border-transparent px-1 pt-1 text-sm font-medium leading-5 text-ink-500 transition duration-150 ease-in-out hover:border-ink-300 hover:text-ink-800 focus:border-ink-300 focus:text-ink-800 focus:outline-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
