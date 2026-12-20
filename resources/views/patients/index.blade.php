<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Core Operations</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Patients</h1>
                <p class="mt-1 text-sm text-ink-500">Manage patient records, identifiers, and access.</p>
            </div>
            @can('patients.add')
                <a href="{{ route('patients.create') }}" class="ui-btn-primary no-print">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 5v14m7-7H5"/></svg>
                    <span>Add Patient</span>
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <div class="rounded-xl border border-success-ring bg-success-soft px-4 py-3 text-sm text-success">{{ session('status') }}</div>
        @endif
        @if(session('import_errors'))
            <div class="rounded-xl border border-warning-ring bg-warning-soft px-4 py-3 text-sm text-warning">
                <p class="font-semibold">Import completed with issues</p>
                <ul class="mt-1 list-disc pl-5">@foreach((array) session('import_errors') as $err)<li>{{ $err }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="ui-card p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 pb-4">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('patients.index') }}" class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold {{ $search === '' ? 'border-brand-200 bg-brand-50 text-brand-800' : 'border-ink-200 bg-white text-ink-600 hover:bg-slate-50' }}">
                        <span>Patient List</span>
                        <span class="ui-pill {{ $search === '' ? 'ui-pill-info' : 'ui-pill-neutral' }} tabular-nums">{{ $patients->total() }}</span>
                    </a>
                    @if($search !== '')
                        <span class="ui-pill ui-pill-warning">Filtered</span>
                    @endif
                </div>
                <p class="text-xs text-ink-500">Showing <span class="font-semibold text-ink-700 tabular-nums">{{ $patients->firstItem() ?? 0 }}-{{ $patients->lastItem() ?? 0 }}</span> of <span class="font-semibold text-ink-700 tabular-nums">{{ $patients->total() }}</span></p>
            </div>

            <form method="GET" class="mt-4 grid grid-cols-1 gap-3 lg:grid-cols-[minmax(0,1fr)_auto_auto_auto] lg:items-end">
                <div>
                    <label for="patient-search" class="ui-label">Search</label>
                    <div class="relative mt-1.5">
                        <x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                        <input id="patient-search" name="q" value="{{ $search }}" placeholder="Search name, phone, or patient number" class="ui-input h-10 pl-9 text-sm" />
                    </div>
                </div>
                <div class="hidden lg:block">
                    <label class="ui-label">Page size</label>
                    <div class="mt-1.5 inline-flex h-10 items-center rounded-lg border border-ink-200 bg-slate-50 px-3 text-sm text-ink-600 tabular-nums">15 / page</div>
                </div>
                <button class="ui-btn-primary h-10">
                    <x-icons.search class="h-4 w-4" />
                    <span>Search</span>
                </button>
                @if($search !== '')
                    <a href="{{ route('patients.index') }}" class="ui-btn-secondary h-10">
                        <x-icons.close class="h-4 w-4" />
                        <span>Reset</span>
                    </a>
                @endif
            </form>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700 ring-1 ring-brand-100"><x-icons.users class="h-4 w-4" /></span>
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Patient records</h2>
                        <p class="text-xs text-ink-500">Branch-access scoped patient directory.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 text-xs text-ink-500">
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $patients->total() }} total</span>
                </div>
            </div>

            <div class="ui-table-wrap">
                <table class="ui-table min-w-[860px]">
                    <thead>
                        <tr>
                            <th scope="col" class="ui-th">Patient No</th>
                            <th scope="col" class="ui-th">Name</th>
                            <th scope="col" class="ui-th">Phone</th>
                            <th scope="col" class="ui-th">DOB</th>
                            <th scope="col" class="ui-th">Status</th>
                            <th scope="col" class="ui-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @forelse($patients as $p)
                            <tr class="hover:bg-slate-50/70">
                                <td class="ui-td whitespace-nowrap font-semibold text-ink-900 tabular-nums">{{ $p->patient_no }}</td>
                                <td class="ui-td">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-ink-900">{{ $p->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-ink-500">{{ $p->email ?: 'No email' }}</p>
                                    </div>
                                </td>
                                <td class="ui-td whitespace-nowrap tabular-nums text-ink-600">{{ $p->phone ?: '—' }}</td>
                                <td class="ui-td whitespace-nowrap tabular-nums text-ink-600">{{ optional($p->dob)->format('Y-m-d') ?: '—' }}</td>
                                <td class="ui-td whitespace-nowrap">
                                    @if($p->is_dead)
                                        <x-ui.status-pill status="deceased" label="Deceased" />
                                    @elseif($p->is_active)
                                        <x-ui.status-pill status="active" label="Active" />
                                    @else
                                        <x-ui.status-pill status="inactive" label="Disabled" />
                                    @endif
                                </td>
                                <td class="ui-td">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @can('patients.view')
                                            <a class="ui-icon-btn h-8 w-8" href="{{ route('patients.show', $p) }}" title="View" aria-label="View patient">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 12s3.75-6 9.75-6 9.75 6 9.75 6-3.75 6-9.75 6S2.25 12 2.25 12Z"/><circle cx="12" cy="12" r="2.5" stroke-width="1.5"/></svg>
                                            </a>
                                        @endcan
                                        @can('patients.edit')
                                            <a class="ui-icon-btn h-8 w-8" href="{{ route('patients.edit', $p) }}" title="Edit" aria-label="Edit patient">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L7.5 19.152 3 20.25l1.098-4.5L16.862 4.487Z"/></svg>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10">
                                    <x-ui.empty-state title="No patients found" description="Try another name, phone number, or patient number.">
                                        @can('patients.add')
                                            <x-slot name="actions">
                                                <a href="{{ route('patients.create') }}" class="ui-btn-primary">Add Patient</a>
                                            </x-slot>
                                        @endcan
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($patients->hasPages())
                <div class="border-t border-ink-200 px-4 py-3 sm:px-5">{{ $patients->links() }}</div>
            @endif
        </div>

        @can('patients.add')
            <details class="ui-card group">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-semibold text-ink-900">Import Patients (CSV)</h3>
                        <p class="mt-1 text-sm text-ink-500">Columns: name, guardian_name, gender, dob, phone, email, address, blood_group</p>
                    </div>
                    <x-icons.chevron-down class="h-4 w-4 text-ink-400 transition group-open:rotate-180" />
                </summary>
                <div class="border-t border-ink-200 px-5 py-4">
                    <form method="POST" action="{{ route('patients.import') }}" enctype="multipart/form-data" class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        @csrf
                        <input type="file" name="file" accept=".csv,.txt" required class="ui-input h-10 py-1.5 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-800" />
                        <button class="ui-btn-secondary h-10">Import CSV</button>
                    </form>
                </div>
            </details>
        @endcan
    </div>
</x-app-layout>
