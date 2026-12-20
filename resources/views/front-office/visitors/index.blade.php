<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Front Office</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Visitors</h1>
                <p class="mt-1 text-sm text-ink-500">Log and track visitor movement across the hospital.</p>
            </div>
            @can('front-office.add')
                <a href="{{ route('front-office.visitors.create') }}" class="ui-btn-primary">Log Visitor</a>
            @endcan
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

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Visitor log</h2>
                        <p class="mt-1 text-sm text-ink-500">Current and completed visits.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $visitors->total() }}</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[900px]">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">Name</th>
                                <th scope="col" class="ui-th">Phone</th>
                                <th scope="col" class="ui-th">Purpose</th>
                                <th scope="col" class="ui-th">Patient</th>
                                <th scope="col" class="ui-th">In</th>
                                <th scope="col" class="ui-th">Out</th>
                                <th scope="col" class="ui-th text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($visitors as $visitor)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td font-medium text-ink-900">{{ $visitor->name }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $visitor->phone }}</td>
                                    <td class="ui-td">{{ $visitor->purpose }}</td>
                                    <td class="ui-td">{{ $visitor->patient?->name }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ optional($visitor->visited_at)->format('Y-m-d H:i') }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">
                                        {{ optional($visitor->out_at)->format('Y-m-d H:i') }}
                                        @if(!$visitor->out_at)
                                            <x-ui.status-pill status="pending" label="In visit" class="ml-2" />
                                        @else
                                            <x-ui.status-pill status="completed" label="Out" class="ml-2" />
                                        @endif
                                    </td>
                                    <td class="ui-td text-right">
                                        @if(!$visitor->out_at)
                                            @can('front-office.edit')
                                                <form method="POST" action="{{ route('front-office.visitors.out', $visitor) }}" class="inline">@csrf @method('PATCH')
                                                    <button type="submit" class="ui-btn-secondary">Mark out</button>
                                                </form>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10">
                                        <x-ui.empty-state title="No visitors logged" description="Log a visitor to start tracking visits." />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $visitors->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
