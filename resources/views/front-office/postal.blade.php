<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Front Office</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Postal Dispatch / Receive</h1>
            <p class="mt-1 text-sm text-ink-500">Track postal items sent from and received by the hospital.</p>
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
                        <h2 class="text-base font-semibold text-ink-900">New postal record</h2>
                        <p class="mt-1 text-sm text-ink-500">Capture dispatch and receive details.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('front-office.postal.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-4">@csrf
                        <input name="reference_no" placeholder="Reference No" class="ui-input h-10 text-sm">
                        <select name="type" class="ui-input ui-select-custom h-10 appearance-none pr-10 text-sm" required><option value="dispatch">Dispatch</option><option value="receive">Receive</option></select>
                        <input type="date" name="date" value="{{ now()->toDateString() }}" class="ui-input h-10 text-sm" required>
                        <input name="from_title" placeholder="From" class="ui-input h-10 text-sm">
                        <input name="to_title" placeholder="To" class="ui-input h-10 text-sm">
                        <input name="address" placeholder="Address" class="ui-input h-10 text-sm md:col-span-2">
                        <input name="note" placeholder="Note" class="ui-input h-10 text-sm">
                        <div class="md:col-span-4"><button type="submit" class="ui-btn-primary">Save</button></div>
                    </form>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Postal register</h2>
                        <p class="mt-1 text-sm text-ink-500">Recorded dispatches and receipts.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $items->total() }}</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[860px]">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">Date</th>
                                <th scope="col" class="ui-th">Type</th>
                                <th scope="col" class="ui-th">Ref</th>
                                <th scope="col" class="ui-th">From</th>
                                <th scope="col" class="ui-th">To</th>
                                <th scope="col" class="ui-th">Note</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($items as $item)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $item->date?->format('Y-m-d') }}</td>
                                    <td class="ui-td"><x-ui.status-pill status="info" :label="$item->type" /></td>
                                    <td class="ui-td font-medium text-ink-900">{{ $item->reference_no }}</td>
                                    <td class="ui-td">{{ $item->from_title }}</td>
                                    <td class="ui-td">{{ $item->to_title }}</td>
                                    <td class="ui-td text-ink-600">{{ $item->note }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10">
                                        <x-ui.empty-state title="No postal records" description="Dispatches and receipts will be listed here." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $items->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
