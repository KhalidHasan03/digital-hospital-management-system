<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Front Office</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Phone Call Log</h1>
            <p class="mt-1 text-sm text-ink-500">Record incoming and outgoing calls with their outcome.</p>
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
                        <h2 class="text-base font-semibold text-ink-900">New call</h2>
                        <p class="mt-1 text-sm text-ink-500">Add a call to the front-office log.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('front-office.phone-calls.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-4">@csrf
                        <input name="name" placeholder="Name" class="ui-input h-10 text-sm">
                        <input name="phone" placeholder="Phone" class="ui-input h-10 text-sm tabular-nums">
                        <input type="date" name="call_date" value="{{ now()->toDateString() }}" class="ui-input h-10 text-sm" required>
                        <select name="call_type" class="ui-input ui-select-custom h-10 appearance-none pr-10 text-sm" required><option value="incoming">Incoming</option><option value="outgoing">Outgoing</option></select>
                        <input name="duration" placeholder="Duration" class="ui-input h-10 text-sm">
                        <input name="subject" placeholder="Subject" class="ui-input h-10 text-sm md:col-span-2">
                        <input name="note" placeholder="Note" class="ui-input h-10 text-sm">
                        <div class="md:col-span-4"><button type="submit" class="ui-btn-primary">Save</button></div>
                    </form>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Call history</h2>
                        <p class="mt-1 text-sm text-ink-500">Logged calls in the active branch.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $logs->total() }}</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[860px]">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">Date</th>
                                <th scope="col" class="ui-th">Type</th>
                                <th scope="col" class="ui-th">Name</th>
                                <th scope="col" class="ui-th">Phone</th>
                                <th scope="col" class="ui-th">Subject</th>
                                <th scope="col" class="ui-th">Note</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($logs as $log)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $log->call_date?->format('Y-m-d') }}</td>
                                    <td class="ui-td"><x-ui.status-pill status="info" :label="$log->call_type" /></td>
                                    <td class="ui-td font-medium text-ink-900">{{ $log->name }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $log->phone }}</td>
                                    <td class="ui-td">{{ $log->subject }}</td>
                                    <td class="ui-td text-ink-600">{{ $log->note }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10">
                                        <x-ui.empty-state title="No call logs" description="Calls recorded at the front office will appear here." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $logs->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
