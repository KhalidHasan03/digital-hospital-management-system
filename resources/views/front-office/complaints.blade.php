<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Front Office</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Complaints</h1>
            <p class="mt-1 text-sm text-ink-500">Register complaints and track their resolution.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="ui-card p-2">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('front-office.visitors.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('front-office.visitors.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Visitors</a>
                    <a href="{{ route('front-office.phone-calls.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('front-office.phone-calls.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Phone Calls</a>
                    <a href="{{ route('front-office.postal.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('front-office.postal.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Postal</a>
                    <a href="{{ route('front-office.complaints.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('front-office.complaints.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Complaints</a>
                </div>
            </div>

            @if(session('status'))
                <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
            @endif
            @if($errors->any())
                <x-ui.banner tone="danger">{{ $errors->first() }}</x-ui.banner>
            @endif

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">New complaint</h2>
                        <p class="mt-1 text-sm text-ink-500">Record the complainant and assign an owner if needed.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('front-office.complaints.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-4">@csrf
                        <input name="complainant_name" placeholder="Complainant name" class="ui-input h-10 text-sm" required>
                        <input name="phone" placeholder="Phone" class="ui-input h-10 text-sm tabular-nums">
                        <input name="complaint_type" placeholder="Type" class="ui-input h-10 text-sm">
                        <input name="source" placeholder="Source" class="ui-input h-10 text-sm">
                        <input type="date" name="date" value="{{ now()->toDateString() }}" class="ui-input h-10 text-sm" required>
                        <select name="assigned_to" class="ui-input ui-select-custom h-10 appearance-none pr-10 text-sm"><option value="">Assign to (optional)</option>@foreach($staff as $member)<option value="{{ $member->id }}">{{ $member->name }}</option>@endforeach</select>
                        <input name="description" placeholder="Description" class="ui-input h-10 text-sm md:col-span-2">
                        <div class="md:col-span-4"><button type="submit" class="ui-btn-primary">Save</button></div>
                    </form>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Complaint register</h2>
                        <p class="mt-1 text-sm text-ink-500">Update status and action taken per complaint.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $complaints->total() }}</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[980px]">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">Date</th>
                                <th scope="col" class="ui-th">Complainant</th>
                                <th scope="col" class="ui-th">Type</th>
                                <th scope="col" class="ui-th">Assigned</th>
                                <th scope="col" class="ui-th">Status</th>
                                <th scope="col" class="ui-th">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($complaints as $complaint)
                                <tr class="align-top hover:bg-slate-50/70">
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $complaint->date?->format('Y-m-d') }}</td>
                                    <td class="ui-td">
                                        <span class="font-medium text-ink-900">{{ $complaint->complainant_name }}</span>
                                        <div class="mt-0.5 text-xs tabular-nums text-ink-500">{{ $complaint->phone }}</div>
                                        <div class="mt-0.5 text-xs text-ink-500">{{ $complaint->description }}</div>
                                    </td>
                                    <td class="ui-td">{{ $complaint->complaint_type }}</td>
                                    <td class="ui-td">{{ $complaint->assignee?->name ?? '-' }}</td>
                                    <td class="ui-td">
                                        <x-ui.status-pill :status="$complaint->status === 'resolved' ? 'approved' : ($complaint->status === 'in_progress' ? 'warning' : 'info')" :label="$complaint->status" />
                                    </td>
                                    <td class="ui-td">
                                        <form method="POST" action="{{ route('front-office.complaints.update', $complaint) }}" class="space-y-2">@csrf @method('PATCH')
                                            <select name="status" class="ui-input ui-select-custom h-9 text-xs">@foreach(['open','in_progress','resolved'] as $s)<option value="{{ $s }}" @selected($complaint->status===$s)>{{ $s }}</option>@endforeach</select>
                                            <input name="action_taken" value="{{ $complaint->action_taken }}" placeholder="Action taken" class="ui-input h-9 w-full text-xs">
                                            <button type="submit" class="ui-btn-primary px-3 py-1.5 text-xs">Update</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10">
                                        <x-ui.empty-state title="No complaints" description="New complaints will appear here for follow-up." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $complaints->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
