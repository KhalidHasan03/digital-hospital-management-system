<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Reports</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">IPD Census</h2>
        </div>
    </x-slot>
    <div class="space-y-4">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Filters</p>
                    <p class="mt-1 text-sm text-ink-500">Admissions and discharges within the selected date range.</p>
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
                    <div class="ml-auto flex flex-wrap items-center gap-2">
                        <a class="ui-btn-secondary" href="{{ request()->fullUrlWithQuery(['export'=>'csv']) }}">CSV/Excel</a>
                        <a class="ui-btn-secondary" href="{{ request()->fullUrlWithQuery(['export'=>'pdf']) }}">PDF</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Admissions</p>
                    <p class="mt-1 text-sm text-ink-500">Patients admitted in range.</p>
                </div>
                <span class="ui-pill ui-pill-info tabular-nums">{{ $admitted->count() }}</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">IPD No</th>
                            <th class="ui-th">Patient</th>
                            <th class="ui-th">Doctor</th>
                            <th class="ui-th">Admission</th>
                            <th class="ui-th">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($admitted as $r)
                        <tr>
                            <td class="ui-td font-medium text-ink-900">{{ $r->ipd_no }}</td>
                            <td class="ui-td">{{ $r->patient?->name ?? '—' }}</td>
                            <td class="ui-td">{{ $r->doctor?->name ?? '—' }}</td>
                            <td class="ui-td tabular-nums text-ink-600">{{ optional($r->admission_at)->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="ui-td"><x-ui.status-pill :status="$r->status" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8"><x-ui.empty-state title="No admissions in range" description="No IPD admissions found for the selected dates." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Discharges</p>
                    <p class="mt-1 text-sm text-ink-500">Patients discharged in range.</p>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $discharged->count() }}</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">IPD No</th>
                            <th class="ui-th">Patient</th>
                            <th class="ui-th">Doctor</th>
                            <th class="ui-th">Admission</th>
                            <th class="ui-th">Discharge</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($discharged as $r)
                        <tr>
                            <td class="ui-td font-medium text-ink-900">{{ $r->ipd_no }}</td>
                            <td class="ui-td">{{ $r->patient?->name ?? '—' }}</td>
                            <td class="ui-td">{{ $r->doctor?->name ?? '—' }}</td>
                            <td class="ui-td tabular-nums text-ink-600">{{ optional($r->admission_at)->format('Y-m-d H:i') ?? '—' }}</td>
                            <td class="ui-td tabular-nums text-ink-600">{{ optional($r->discharge_at)->format('Y-m-d H:i') ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8"><x-ui.empty-state title="No discharges in range" description="No IPD discharges found for the selected dates." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
