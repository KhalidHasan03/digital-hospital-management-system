<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Reports</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">{{ $title }}</h2>
        </div>
    </x-slot>
    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Filters</p>
                    <p class="mt-1 text-sm text-ink-500">Narrow the report window and export the same result set.</p>
                </div>
                <a class="ui-btn-secondary" href="{{ route('reports.index') }}">Back</a>
            </div>
            <div class="ui-card-body">
                <form method="GET" class="flex flex-wrap items-end gap-3">
                    <label class="block">
                        <span class="ui-label">From</span>
                        <input type="date" name="from" value="{{ $from }}" class="ui-input mt-1">
                    </label>
                    <label class="block">
                        <span class="ui-label">To</span>
                        <input type="date" name="to" value="{{ $to }}" class="ui-input mt-1">
                    </label>
                    <x-primary-button>Filter</x-primary-button>
                    @if(request()->filled('from') || request()->filled('to'))<a class="ui-link text-sm" href="{{ url()->current() }}">Reset filters</a>@endif
                    <div class="ml-auto flex flex-wrap items-center gap-2">
                        <a class="ui-btn-secondary" href="{{ url()->current() }}?from={{ $from }}&to={{ $to }}&export=csv">CSV/Excel</a>
                        <a class="ui-btn-secondary" href="{{ url()->current() }}?from={{ $from }}&to={{ $to }}&export=pdf">PDF</a>
                    </div>
                </form>
            </div>
        </div>
        <div class="ui-card">
            <div class="ui-card-body">
                {{ $slot }}
            </div>
        </div>
    </div>
</x-app-layout>
