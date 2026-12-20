<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Inpatient</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">IPD Admissions</h2>
                <p class="mt-1 text-sm text-ink-500">Track admitted patients, beds, and discharge status.</p>
            </div>
            @can('ipd.add')
                <a href="{{ route('ipd.admissions.create') }}" class="ui-btn-primary">New Admission</a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif

        <form method="GET" class="ui-card grid grid-cols-1 gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_12rem_auto_auto] sm:items-end">
            <div class="min-w-0">
                <label class="ui-label" for="ipd-q">Search</label>
                <div class="relative mt-1">
                    <x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                    <input id="ipd-q" name="q" value="{{ $search }}" placeholder="Search IPD number or patient" class="ui-input h-10 pl-9 text-sm">
                </div>
            </div>
            <div>
                <label class="ui-label" for="ipd-status">Status</label>
                <div class="relative mt-1">
                    <select id="ipd-status" name="status" class="ui-input ui-select-custom h-10 appearance-none pr-9 text-sm">
                        <option value="">All statuses</option>
                        @foreach(['admitted','discharged','cancelled'] as $s)
                            <option value="{{$s}}" @selected($status===$s)>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                    <x-icons.chevron-down class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                </div>
            </div>
            <button class="ui-btn-primary h-10">
                <x-icons.search class="h-4 w-4" />
                Filter
            </button>
            @if($search !== '' || $status !== '')
                <a href="{{ route('ipd.admissions.index') }}" class="ui-btn-secondary h-10">Reset</a>
            @endif
        </form>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Admissions</p>
                    <h3 class="text-base font-semibold text-ink-900">Current admissions</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $admissions->total() }} total</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">IPD No</th>
                            <th class="ui-th">Patient</th>
                            <th class="ui-th">Doctor</th>
                            <th class="ui-th">Bed</th>
                            <th class="ui-th">Admitted</th>
                            <th class="ui-th">Status</th>
                            <th class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($admissions as $a)
                            <tr>
                                <td class="ui-td font-medium text-ink-900">{{ $a->ipd_no }}</td>
                                <td class="ui-td">
                                    <div class="font-medium text-ink-900">{{ $a->patient?->name ?? '—' }}</div>
                                    <div class="text-xs text-ink-500">{{ $a->patient?->patient_no ?? '—' }}</div>
                                </td>
                                <td class="ui-td">{{ $a->doctor?->name ?? '—' }}</td>
                                <td class="ui-td">{{ $a->currentBedAllotment?->bed?->name ?? '—' }}</td>
                                <td class="ui-td text-ink-500 tabular-nums">{{ optional($a->admission_at)->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="ui-td"><x-ui.status-pill :status="$a->status" /></td>
                                <td class="ui-td text-right">
                                    <a class="ui-link font-medium" href="{{ route('ipd.admissions.show', $a) }}">View</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-8">
                                    <x-ui.empty-state title="No admissions found" description="Try another IPD number, patient, or status filter." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($admissions->hasPages())
                <div class="border-t border-ink-200 px-4 py-3">{{ $admissions->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
