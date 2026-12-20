<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Account</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">{{ __('My Profile') }}</h2>
            <p class="mt-1 text-sm text-ink-500">Manage your personal details, security, and account preferences.</p>
        </div>
    </x-slot>

    @php
        $staff = $user->staff;
        $photoUrl = $staff?->photo_path ? asset('storage/'.$staff->photo_path) : null;
        $nameParts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
        $initials = collect($nameParts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        $initials = $initials !== '' ? $initials : 'U';
        $roleNames = $user->roles?->pluck('name')->filter()->values() ?? collect();
        $primaryRole = $roleNames->first() ?? ($staff?->is_doctor ? 'Doctor' : 'Staff Member');
    @endphp

    <div class="mx-auto max-w-6xl space-y-6">
        <div class="ui-card overflow-hidden">
            <div class="border-b border-ink-200 bg-gradient-to-r from-brand-800 via-brand-700 to-brand-600 px-6 py-6 sm:px-8">
                <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4 sm:gap-5">
                        <div class="relative shrink-0">
                            @if($photoUrl)
                                <img src="{{ $photoUrl }}" alt="{{ $user->name }}" class="h-20 w-20 rounded-2xl border-2 border-white/30 object-cover shadow-card sm:h-24 sm:w-24">
                            @else
                                <div class="flex h-20 w-20 items-center justify-center rounded-2xl border-2 border-white/20 bg-white/15 text-2xl font-semibold tracking-tight text-white shadow-card backdrop-blur-sm sm:h-24 sm:w-24">
                                    {{ $initials }}
                                </div>
                            @endif
                            <span class="absolute -bottom-1 -right-1 inline-flex h-6 w-6 items-center justify-center rounded-full border-2 border-brand-700 {{ $user->email_verified_at ? 'bg-success text-white' : 'bg-warning text-white' }}" title="{{ $user->email_verified_at ? 'Email verified' : 'Email not verified' }}">
                                @if($user->email_verified_at)
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.2 7.25a1 1 0 0 1-1.42 0l-3.8-3.8a1 1 0 1 1 1.42-1.415l3.09 3.09 6.49-6.534a1 1 0 0 1 1.414-.005Z" clip-rule="evenodd"/></svg>
                                @else
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                                @endif
                            </span>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-brand-100/90">{{ $primaryRole }}</p>
                            <h3 class="mt-1 truncate text-2xl font-semibold tracking-tight text-white sm:text-3xl">{{ $user->name }}</h3>
                            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-brand-50/90">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="h-4 w-4 text-brand-100/80" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M3 5.75A1.75 1.75 0 0 1 4.75 4h10.5A1.75 1.75 0 0 1 17 5.75v8.5A1.75 1.75 0 0 1 15.25 16H4.75A1.75 1.75 0 0 1 3 14.25v-8.5Z" stroke-width="1.5"/><path d="m4 6 5.4 4.2a1 1 0 0 0 1.2 0L16 6" stroke-width="1.5" stroke-linecap="round"/></svg>
                                    <span class="truncate">{{ $user->email }}</span>
                                </span>
                                @if($staff?->employee_no)
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="h-4 w-4 text-brand-100/80" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M5 4.75h10A1.25 1.25 0 0 1 16.25 6v8A1.25 1.25 0 0 1 15 15.25H5A1.25 1.25 0 0 1 3.75 14V6A1.25 1.25 0 0 1 5 4.75Z" stroke-width="1.5"/><path d="M7 8h6M7 11h3.5" stroke-width="1.5" stroke-linecap="round"/></svg>
                                        <span class="tabular-nums">{{ $staff->employee_no }}</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @forelse($roleNames as $role)
                            <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm">{{ $role }}</span>
                        @empty
                            <span class="inline-flex items-center rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-semibold text-white backdrop-blur-sm">{{ $primaryRole }}</span>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 divide-y divide-ink-200 bg-white sm:grid-cols-2 lg:grid-cols-4 sm:divide-x sm:divide-y-0">
                <div class="px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">Department</p>
                    <p class="mt-1 text-sm font-medium text-ink-900">{{ $staff?->department?->name ?? 'Not assigned' }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">Designation</p>
                    <p class="mt-1 text-sm font-medium text-ink-900">{{ $staff?->designation?->name ?? 'Not assigned' }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">Branch</p>
                    <p class="mt-1 text-sm font-medium text-ink-900">{{ $staff?->branch?->name ?? (session('active_branch_name') ?: 'Not assigned') }}</p>
                </div>
                <div class="px-5 py-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">Account Status</p>
                    <div class="mt-1">
                        @if($user->email_verified_at)
                            <x-ui.status-pill variant="success">Verified</x-ui.status-pill>
                        @else
                            <x-ui.status-pill variant="warning">Verification pending</x-ui.status-pill>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <div class="space-y-6 xl:col-span-2">
                <div class="ui-card">
                    <div class="ui-card-body sm:p-6">
                        <div class="max-w-2xl">
                            @include('profile.partials.update-profile-information-form')
                        </div>
                    </div>
                </div>

                <div class="ui-card">
                    <div class="ui-card-body sm:p-6">
                        <div class="max-w-2xl">
                            @include('profile.partials.update-password-form')
                        </div>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <p class="ui-kicker">Overview</p>
                            <h3 class="mt-1 text-base font-semibold text-ink-900">Account details</h3>
                        </div>
                    </div>
                    <div class="ui-card-body space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M10 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-5 6c0-2.5 2.2-4 5-4s5 1.5 5 4" stroke-width="1.5" stroke-linecap="round"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium uppercase tracking-wide text-ink-500">Full name</p>
                                <p class="mt-0.5 text-sm font-medium text-ink-900">{{ $user->name }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-ink-600">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M3 5.75A1.75 1.75 0 0 1 4.75 4h10.5A1.75 1.75 0 0 1 17 5.75v8.5A1.75 1.75 0 0 1 15.25 16H4.75A1.75 1.75 0 0 1 3 14.25v-8.5Z" stroke-width="1.5"/><path d="m4 6 5.4 4.2a1 1 0 0 0 1.2 0L16 6" stroke-width="1.5" stroke-linecap="round"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium uppercase tracking-wide text-ink-500">Email address</p>
                                <p class="mt-0.5 break-all text-sm font-medium text-ink-900">{{ $user->email }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-ink-600">
                                <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M6 4.5h8M6 8h8M6 11.5h5M5 3h10a1 1 0 0 1 1 1v12l-2.5-1.5L11 16l-2.5-1.5L6 16l-2.5-1.5V4a1 1 0 0 1 1-1Z" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium uppercase tracking-wide text-ink-500">Member since</p>
                                <p class="mt-0.5 text-sm font-medium text-ink-900">{{ $user->created_at?->format('d M Y') ?? '—' }}</p>
                            </div>
                        </div>
                        @if($staff?->phone)
                            <div class="flex items-start gap-3">
                                <div class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-ink-600">
                                    <svg class="h-4.5 w-4.5" viewBox="0 0 20 20" fill="none" stroke="currentColor" aria-hidden="true"><path d="M6.5 3.75h1.75l1 3-1.25.75a7.5 7.5 0 0 0 3.5 3.5l.75-1.25 3 1v1.75A1.75 1.75 0 0 1 13.5 14.25 9.75 9.75 0 0 1 3.75 4.5 1.75 1.75 0 0 1 5.5 2.75Z" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-medium uppercase tracking-wide text-ink-500">Phone</p>
                                    <p class="mt-0.5 text-sm font-medium tabular-nums text-ink-900">{{ $staff->phone }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="ui-card border-danger/20">
                    <div class="ui-card-body sm:p-6">
                        @include('profile.partials.delete-user-form')
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
