@props(['eyebrow' => null, 'title', 'description' => null])

<header {{ $attributes->class('mb-6') }}>
    @if($eyebrow)<p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $eyebrow }}</p>@endif
    <h1 class="{{ $eyebrow ? 'mt-1' : '' }} text-xl font-semibold tracking-tight text-ink-900">{{ $title }}</h1>
    @if($description)<p class="mt-1 text-sm text-ink-500">{{ $description }}</p>@endif
    @if(isset($actions))<div class="mt-4 flex flex-wrap items-center gap-2">{{ $actions }}</div>@endif
</header>
