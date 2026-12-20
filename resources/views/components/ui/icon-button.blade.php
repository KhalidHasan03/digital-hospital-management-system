@props(['label', 'href' => null, 'type' => 'button'])

@if($href)
    <a href="{{ $href }}" {{ $attributes->class('ui-icon-btn') }} aria-label="{{ $label }}" title="{{ $label }}">
        {{ $slot }}
        <span class="sr-only">{{ $label }}</span>
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->class('ui-icon-btn') }} aria-label="{{ $label }}" title="{{ $label }}">
        {{ $slot }}
        <span class="sr-only">{{ $label }}</span>
    </button>
@endif
