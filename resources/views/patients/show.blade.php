<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex min-w-0 items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-base font-bold text-brand-800 ring-1 ring-brand-200">
                    {{ strtoupper(mb_substr($patient->name ?: 'P', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="ui-kicker">Core Operations / Patient</p>
                        @if($patient->is_dead)
                            <x-ui.status-pill status="deceased" label="Deceased" />
                        @elseif($patient->is_active)
                            <x-ui.status-pill status="active" label="Active" />
                        @else
                            <x-ui.status-pill status="inactive" label="Disabled" />
                        @endif
                    </div>
                    <h1 class="mt-1 truncate text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Patient: {{ $patient->name }} ({{ $patient->patient_no }})</h1>
                    <p class="mt-1 text-sm text-ink-500">Patient profile, identifiers, and record controls.</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('patients.edit')<a href="{{ route('patients.edit',$patient) }}" class="ui-btn-primary">Edit</a>@endcan
                @can('patients.view')<a href="{{ route('patients.id-card',$patient) }}" class="ui-btn-secondary">ID Card</a>@endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
        @endif

        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Patient profile</h2>
                    <p class="mt-1 text-sm text-ink-500">Demographics, contact details, and clinical notes.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Patient No</dt>
                        <dd class="mt-1.5 text-sm font-semibold text-ink-900 tabular-nums">{{ $patient->patient_no }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Status</dt>
                        <dd class="mt-1.5">
                            @if($patient->is_dead)
                                <x-ui.status-pill status="deceased" label="Deceased" />
                            @elseif($patient->is_active)
                                <x-ui.status-pill status="active" label="Active" />
                            @else
                                <x-ui.status-pill status="inactive" label="Disabled" />
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Name</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Guardian</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->guardian_name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Phone</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $patient->phone ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">DOB</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ optional($patient->dob)->format('Y-m-d') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Gender</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->gender ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Blood Group</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->blood_group ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">TPA</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->tpaOrganization?->name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">TPA Member No</dt>
                        <dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $patient->tpa_member_no ?: '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Address</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->address ?: '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Allergies</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->allergies ?: '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Remarks</dt>
                        <dd class="mt-1.5 text-sm text-ink-900">{{ $patient->remarks ?: '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="ui-card border-danger-ring">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Record controls</h2>
                    <p class="mt-1 text-sm text-ink-500">Status changes and destructive actions.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <div class="flex flex-wrap items-center gap-2">
                    @can('patients.edit')
                        <form method="POST" action="{{ route('patients.toggle-active',$patient) }}">@csrf @method('PATCH')<button class="ui-btn-secondary">{{ $patient->is_active ? 'Disable' : 'Enable' }}</button></form>
                        <form method="POST" action="{{ route('patients.mark-deceased',$patient) }}">@csrf @method('PATCH')<button class="ui-btn-danger" onclick="return confirm('Mark deceased?')">Mark Deceased</button></form>
                    @endcan
                    @can('patients.delete')
                        <form method="POST" action="{{ route('patients.destroy',$patient) }}">@csrf @method('DELETE')<button class="ui-btn-danger" onclick="return confirm('Delete patient?')">Delete</button></form>
                    @endcan
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
