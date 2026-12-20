<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Configuration</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Master Data</h2>
        </div>
    </x-slot>
    <div class="max-w-5xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Catalogs</p>
                    <p class="mt-1 text-sm text-ink-500">Manage shared reference data used across clinical and billing workflows.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach(['shifts'=>'Shifts','charge-categories'=>'Charge Categories','charges'=>'Charges','floors'=>'Floors','bed-types'=>'Bed Types','bed-groups'=>'Bed Groups','beds'=>'Beds','tpa-organizations'=>'TPA Organizations','medicine-categories'=>'Medicine Categories','medicine-companies'=>'Medicine Companies','suppliers'=>'Suppliers'] as $key=>$label)
                        <a class="flex items-center justify-between rounded-lg border border-ink-200 bg-white px-4 py-3 text-sm font-medium text-ink-800 transition hover:border-brand-200 hover:bg-brand-50/40 hover:text-brand-800" href="{{ route('masters.'.$key.'.index') }}">
                            <span>{{ $label }}</span>
                            <svg class="h-4 w-4 text-ink-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="m7.5 5 5 5-5 5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    @endforeach
                    <a class="flex items-center justify-between rounded-lg border border-brand-200 bg-brand-50/40 px-4 py-3 text-sm font-medium text-brand-800 transition hover:bg-brand-50" href="{{ route('masters.doctor-schedules.index') }}">
                        <span>Doctor Schedules</span>
                        <svg class="h-4 w-4 text-brand-500" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="m7.5 5 5 5-5 5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
