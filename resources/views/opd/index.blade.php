<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Clinical</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">OPD Visits</h1>
                <p class="mt-1 text-sm text-ink-500">Track outpatient visits, assigned doctors, and visit status.</p>
            </div>
            @can('opd.add')
                <a href="{{ route('opd.visits.create') }}" class="ui-btn-primary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M12 5v14m7-7H5"/></svg>
                    <span>New OPD Visit</span>
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <div class="rounded-xl border border-success-ring bg-success-soft px-4 py-3 text-sm text-success">{{ session('status') }}</div>
        @endif

        <div class="ui-card p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 pb-4">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('opd.visits.index') }}" class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm font-semibold {{ $search === '' ? 'border-brand-200 bg-brand-50 text-brand-800' : 'border-ink-200 bg-white text-ink-600 hover:bg-slate-50' }}">
                        <span>Visit Register</span>
                        <span class="ui-pill {{ $search === '' ? 'ui-pill-info' : 'ui-pill-neutral' }} tabular-nums">{{ $visits->total() }}</span>
                    </a>
                    @if($search !== '')
                        <span class="ui-pill ui-pill-warning">Filtered</span>
                    @endif
                </div>
                <p class="text-xs text-ink-500">Showing <span class="font-semibold text-ink-700 tabular-nums">{{ $visits->firstItem() ?? 0 }}-{{ $visits->lastItem() ?? 0 }}</span> of <span class="font-semibold text-ink-700 tabular-nums">{{ $visits->total() }}</span></p>
            </div>
            <form method="GET" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-end">
                <div>
                    <label for="opd-search" class="ui-label">Search</label>
                    <div class="relative mt-1.5">
                        <x-icons.search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
                        <input id="opd-search" name="q" value="{{ $search }}" placeholder="Search OPD number or patient" class="ui-input h-10 pl-9 text-sm">
                    </div>
                </div>
                <button class="ui-btn-primary h-10"><x-icons.search class="h-4 w-4" />Search</button>
                @if($search !== '')
                    <a href="{{ route('opd.visits.index') }}" class="ui-btn-secondary h-10">Reset</a>
                @endif
            </form>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3 sm:px-5">
                <div>
                    <h2 class="text-sm font-semibold text-ink-900">OPD visit records</h2>
                    <p class="text-xs text-ink-500">Latest visits first.</p>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $visits->total() }} total</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table min-w-[860px]">
                    <thead>
                        <tr>
                            <th scope="col" class="ui-th">OPD No</th>
                            <th scope="col" class="ui-th">Visit At</th>
                            <th scope="col" class="ui-th">Patient</th>
                            <th scope="col" class="ui-th">Doctor</th>
                            <th scope="col" class="ui-th">Status</th>
                            <th scope="col" class="ui-th text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-100 bg-white">
                        @forelse($visits as $v)
                            <tr class="hover:bg-slate-50/70">
                                <td class="ui-td whitespace-nowrap font-semibold text-ink-900">{{ $v->opd_no }}</td>
                                <td class="ui-td whitespace-nowrap tabular-nums text-ink-600">{{ optional($v->visit_at)->format('Y-m-d H:i') ?: '—' }}</td>
                                <td class="ui-td font-medium text-ink-800">{{ $v->patient?->name ?: '—' }}</td>
                                <td class="ui-td text-ink-600">{{ $v->doctor?->name ?: '—' }}</td>
                                <td class="ui-td"><x-ui.status-pill :status="(string) $v->status" :label="str($v->status ?: 'unknown')->replace('_',' ')->title()" /></td>
                                <td class="ui-td text-right"><a class="ui-btn-ghost h-8 px-2.5 text-xs" href="{{ route('opd.visits.show', $v) }}">View</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10">
                                    <x-ui.empty-state title="No OPD visits found" description="Try another OPD number or patient name.">
                                        @can('opd.add')
                                            <x-slot name="actions"><a href="{{ route('opd.visits.create') }}" class="ui-btn-primary">New OPD Visit</a></x-slot>
                                        @endcan
                                    </x-ui.empty-state>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($visits->hasPages())
                <div class="border-t border-ink-200 px-4 py-3 sm:px-5">{{ $visits->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
