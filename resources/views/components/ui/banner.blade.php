@props(['tone' => 'info', 'dismissible' => false])

@php
    $tones = [
        'success' => 'border-success/25 bg-success/5 text-ink-900',
        'warning' => 'border-warning/25 bg-warning/5 text-ink-900',
        'danger' => 'border-danger/25 bg-danger/5 text-ink-900',
        'info' => 'border-info/25 bg-info/5 text-ink-900',
    ];
@endphp

<div {{ $attributes->class(['rounded-xl border px-4 py-3 text-sm', $tones[$tone] ?? $tones['info']]) }} @if($dismissible) x-data="{ open: true }" x-show="open" x-cloak @endif>
    <div class="flex items-start justify-between gap-4">
        <div>{{ $slot }}</div>
        @if($dismissible)
            <button type="button" class="shrink-0 text-ink-500 hover:text-ink-900" @click="open = false" aria-label="Dismiss">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        @endif
    </div>
</div>
