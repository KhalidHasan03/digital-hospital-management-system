<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">HR</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Staff</h1>
                <p class="mt-1 text-sm text-ink-500">Manage staff profiles, roles, and department assignments.</p>
            </div>
            @can('staff.add')
                <a href="{{ route('staff.create') }}" class="ui-btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 5v14m7-7H5"/></svg>
                    <span>Add Staff</span>
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <div class="rounded-xl border border-success-ring bg-success-soft px-4 py-3 text-sm text-success">{{ session('status') }}</div>
        @endif

        <div class="ui-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3 sm:px-5">
                <div>
                    <h2 class="text-sm font-semibold text-ink-900">Staff directory</h2>
                    <p class="text-xs text-ink-500">Active branch-scoped staff records.</p>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $staff->total() }} total</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table min-w-[920px]">
                    <thead>
                        <tr>
                            <th scope="col" class="ui-th">Emp No</th>
                            <th scope="col" class="ui-th">Name</th>
                            <th scope="col" class="ui-th">Email</th>
                            <th scope="col" class="ui-th">Department</th>
                            <th scope="col" class="ui-th">Roles</th>
                            <th scope="col" class="ui-th">Status</th>
                            <th scope="col" class="ui-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @forelse($staff as $s)
                            <tr class="hover:bg-slate-50/70">
                                <td class="ui-td whitespace-nowrap font-semibold text-ink-900 tabular-nums">{{ $s->employee_no ?: '—' }}</td>
                                <td class="ui-td">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-ink-900">{{ $s->name }}</p>
                                        <p class="mt-0.5 truncate text-xs text-ink-500">{{ $s->is_doctor ? 'Doctor' : 'Staff' }}{{ $s->designation?->name ? ' · '.$s->designation->name : '' }}</p>
                                    </div>
                                </td>
                                <td class="ui-td text-ink-600">{{ $s->email ?: '—' }}</td>
                                <td class="ui-td text-ink-600">{{ $s->department?->name ?: '—' }}</td>
                                <td class="ui-td text-ink-600">{{ $s->user?->roles?->pluck('name')->join(', ') ?: '—' }}</td>
                                <td class="ui-td">
                                    <x-ui.status-pill :status="$s->is_active ? 'active' : 'inactive'" :label="$s->is_active ? 'Active' : 'Inactive'" />
                                </td>
                                <td class="ui-td">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @can('staff.view')
                                            <a class="ui-btn-ghost h-8 px-2.5 text-xs" href="{{ route('staff.show', $s) }}">View</a>
                                        @endcan
                                        @can('staff.edit')
                                            <a class="ui-btn-ghost h-8 px-2.5 text-xs" href="{{ route('staff.edit', $s) }}">Edit</a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10">
                                    <x-ui.empty-state title="No staff records" description="Add staff members to manage access and clinical assignments.">
                                        @can('staff.add')
                                            <x-slot name="actions"><a href="{{ route('staff.create') }}" class="ui-btn-primary">Add Staff</a></x-slot>
                                        @endcan
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($staff->hasPages())
                <div class="border-t border-ink-200 px-4 py-3 sm:px-5">{{ $staff->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
