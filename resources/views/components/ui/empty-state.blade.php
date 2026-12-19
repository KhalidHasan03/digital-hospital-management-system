@props(['title', 'description' => null])

<div {{ $attributes->class('rounded-xl border border-dashed border-ink-300 bg-white px-6 py-10 text-center') }}>
    <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-brand-700" aria-hidden="true">
        @isset($icon)
            {{ $icon }}
        @else
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 5.5h16v13H4zM8 9h8M8 13h5"/></svg>
        @endisset
    </div>
    <h3 class="mt-3 text-sm font-semibold text-ink-900">{{ $title }}</h3>
    @if($description)<p class="mx-auto mt-1 max-w-md text-sm text-ink-500">{{ $description }}</p>@endif
    @if(isset($actions))<div class="mt-4">{{ $actions }}</div>@endif
</div>
