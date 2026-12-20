<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Analytics</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Reports</h2>
        </div>
    </x-slot>
    <div class="max-w-5xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Available Reports</p>
                    <p class="mt-1 text-sm text-ink-500">Operational and financial summaries with date filters and exports.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach([
                        ['route' => 'reports.income-by-module', 'title' => 'Income by Module', 'desc' => 'Collections grouped by billing module.'],
                        ['route' => 'reports.outstanding-dues', 'title' => 'Outstanding Dues by Patient', 'desc' => 'Unpaid and partially paid invoice balances.'],
                        ['route' => 'reports.pharmacy-stock-expiry', 'title' => 'Pharmacy Stock & Expiry', 'desc' => 'Batch availability and expiry window tracking.'],
                        ['route' => 'reports.daily-collection-cashier', 'title' => 'Daily Collection by Cashier', 'desc' => 'Cashier-wise daily payment totals.'],
                        ['route' => 'reports.ipd-census', 'title' => 'IPD Census', 'desc' => 'Admissions and discharges within a date range.'],
                        ['route' => 'reports.appointment-opd-volume', 'title' => 'Appointment & OPD Volume by Doctor', 'desc' => 'Doctor-wise appointment and OPD visit counts.'],
                    ] as $report)
                        <a class="group flex items-start justify-between gap-4 rounded-lg border border-ink-200 bg-white px-4 py-4 transition hover:border-brand-200 hover:bg-brand-50/40" href="{{ route($report['route']) }}">
                            <div>
                                <p class="text-sm font-semibold text-ink-900 group-hover:text-brand-800">{{ $report['title'] }}</p>
                                <p class="mt-1 text-xs text-ink-500">{{ $report['desc'] }}</p>
                            </div>
                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-ink-400 group-hover:text-brand-600" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="m7.5 5 5 5-5 5" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
