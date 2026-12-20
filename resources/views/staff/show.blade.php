<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="flex min-w-0 items-start gap-4">
                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-brand-100 text-lg font-bold text-brand-800 ring-1 ring-brand-200">
                    {{ strtoupper(mb_substr($staff->name ?: 'S', 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="ui-kicker">HR / Staff Profile</p>
                        <x-ui.status-pill :status="$staff->is_active ? 'active' : 'inactive'" :label="$staff->is_active ? 'Active' : 'Inactive'" />
                        @if($staff->is_doctor)
                            <x-ui.status-pill status="info" label="Doctor" />
                        @endif
                    </div>
                    <h1 class="mt-1 truncate text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">{{ $staff->name }}</h1>
                    <p class="mt-1 text-sm text-ink-500">
                        {{ $staff->employee_no ?: 'No employee no.' }}
                        @if($staff->designation?->name) <span class="text-ink-300">·</span> {{ $staff->designation->name }} @endif
                        @if($staff->department?->name) <span class="text-ink-300">·</span> {{ $staff->department->name }} @endif
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('staff.index') }}" class="ui-btn-secondary">Back</a>
                @can('staff.edit')
                    <a href="{{ route('staff.edit', $staff) }}" class="ui-btn-primary">Edit Staff</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-4" x-data="{ tab: 'profile' }">
        @if(session('status'))
            <div class="rounded-xl border border-success-ring bg-success-soft px-4 py-3 text-sm text-success">{{ session('status') }}</div>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="ui-card p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-ink-500">Department</p>
                <p class="mt-2 text-sm font-semibold text-ink-900">{{ $staff->department?->name ?: '—' }}</p>
            </div>
            <div class="ui-card p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-ink-500">Designation</p>
                <p class="mt-2 text-sm font-semibold text-ink-900">{{ $staff->designation?->name ?: '—' }}</p>
            </div>
            <div class="ui-card p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-ink-500">Roles</p>
                <p class="mt-2 text-sm font-semibold text-ink-900">{{ $staff->user?->roles?->pluck('name')->join(', ') ?: '—' }}</p>
            </div>
            <div class="ui-card p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.14em] text-ink-500">Consultation Fee</p>
                <p class="mt-2 text-sm font-semibold text-ink-900 tabular-nums">{{ $staff->consultation_fee !== null ? number_format((float) $staff->consultation_fee, 2) : '—' }}</p>
            </div>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="border-b border-ink-200 px-4 sm:px-5">
                <nav class="-mb-px flex flex-wrap gap-5" aria-label="Staff profile tabs">
                    @foreach(['profile' => 'Profile', 'access' => 'Account & Access', 'employment' => 'Employment'] as $key => $label)
                        <button type="button"
                            @click="tab = '{{ $key }}'"
                            :class="tab === '{{ $key }}' ? 'border-brand-700 text-brand-800' : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700'"
                            class="border-b-2 px-1 py-3 text-sm font-semibold transition">
                            {{ $label }}
                        </button>
                    @endforeach
                </nav>
            </div>

            <div class="p-5 sm:p-6">
                <div x-show="tab === 'profile'" x-cloak>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Employee No</dt><dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $staff->employee_no ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Full Name</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->name ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Email</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->email ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Phone</dt><dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $staff->phone ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Doctor</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->is_doctor ? 'Yes' : 'No' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Status</dt><dd class="mt-1.5"><x-ui.status-pill :status="$staff->is_active ? 'active' : 'inactive'" :label="$staff->is_active ? 'Active' : 'Inactive'" /></dd></div>
                    </dl>
                </div>

                <div x-show="tab === 'access'" x-cloak>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Email</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->email ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">User Account</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->user ? 'Linked' : 'No linked user' }}</dd></div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Roles</dt>
                            <dd class="mt-2 flex flex-wrap gap-2">
                                @forelse(($staff->user?->roles ?? collect()) as $role)
                                    <span class="ui-pill ui-pill-info">{{ $role->name }}</span>
                                @empty
                                    <span class="text-sm text-ink-500">No roles assigned.</span>
                                @endforelse
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Active Branches</dt>
                            <dd class="mt-2 flex flex-wrap gap-2">
                                @forelse(($staff->user?->activeBranchMemberships ?? collect()) as $branch)
                                    <span class="ui-pill ui-pill-neutral">{{ $branch->name }}</span>
                                @empty
                                    <span class="text-sm text-ink-500">No active branch memberships.</span>
                                @endforelse
                            </dd>
                        </div>
                    </dl>
                </div>

                <div x-show="tab === 'employment'" x-cloak>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-5 sm:grid-cols-2">
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Department</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->department?->name ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Designation</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->designation?->name ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Specialization</dt><dd class="mt-1.5 text-sm text-ink-900">{{ $staff->specialization?->name ?: '—' }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-[0.12em] text-ink-500">Consultation Fee</dt><dd class="mt-1.5 text-sm text-ink-900 tabular-nums">{{ $staff->consultation_fee !== null ? number_format((float) $staff->consultation_fee, 2) : '—' }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>

        @can('staff.delete')
            <div class="ui-card border-danger-ring">
                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Delete staff record</h2>
                        <p class="mt-1 text-sm text-ink-500">This removes the staff record and linked user account.</p>
                    </div>
                    <form method="POST" action="{{ route('staff.destroy', $staff) }}" onsubmit="return confirm('Delete staff?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="ui-btn-danger">Delete</button>
                    </form>
                </div>
            </div>
        @endcan
    </div>
</x-app-layout>
