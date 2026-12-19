@props(['label', 'value', 'detail' => null, 'icon' => null])

<article {{ $attributes->class('ui-card p-5') }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-ink-500">{{ $label }}</p>
        @if($icon)<span class="text-brand-700">{{ $icon }}</span>@endif
    </div>
    <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $value }}</p>
    @if($detail)<p class="mt-2 text-xs text-ink-500">{{ $detail }}</p>@endif
</article>
