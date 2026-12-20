@props(['label', 'value', 'hint' => null, 'icon' => null, 'href' => null])

@php($tag = $href ? 'a' : 'article')
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->class(['ui-card p-5 block', 'transition hover:border-brand-200 hover:shadow-overlay/20 focus:outline-none focus:ring-2 focus:ring-brand-500/25' => $href]) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-ink-500">{{ $label }}</p>
        @if($icon)
            <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">{{ $icon }}</span>
        @endif
    </div>
    <p class="mt-3 text-2xl font-semibold tracking-tight text-ink-900 tabular-nums">{{ $value }}</p>
    @if($hint)<p class="mt-2 text-xs text-ink-500">{{ $hint }}</p>@endif
</{{ $tag }}>
