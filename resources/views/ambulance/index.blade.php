<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Operations</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Ambulance</h1>
            <p class="mt-1 text-sm text-ink-500">Manage vehicles, drivers and ambulance calls.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if(session('status'))
                <x-ui.banner tone="success">{{ session('status') }}</x-ui.banner>
            @endif
            @if($errors->any())
                <x-ui.banner tone="danger">{{ $errors->first() }}</x-ui.banner>
            @endif

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Add Ambulance / Driver</h2>
                            <p class="mt-1 text-sm text-ink-500">Register a vehicle and its driver.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('ambulance.vehicles.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Vehicle number</span>
                                <input name="vehicle_number" placeholder="Vehicle number" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div>
                                <span class="ui-label">Model</span>
                                <input name="model" placeholder="Model" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Driver name</span>
                                <input name="driver_name" placeholder="Driver name" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Driver contact</span>
                                <input name="driver_contact" placeholder="Driver contact" class="ui-input mt-1.5 h-11 tabular-nums">
                            </div>
                            <div>
                                <span class="ui-label">Note</span>
                                <input name="note" placeholder="Note" class="ui-input mt-1.5 h-11">
                            </div>
                            <button type="submit" class="ui-btn-primary">Save Ambulance</button>
                        </form>
                        <div class="mt-4 border-t border-ink-100 pt-4">
                            <p class="ui-kicker">Registered vehicles</p>
                            <ul class="mt-2 space-y-2 text-sm">
                                @forelse($ambulances as $a)
                                    <li class="flex items-center justify-between gap-3 rounded-lg border border-ink-100 bg-slate-50/70 px-3 py-2">
                                        <span class="font-medium text-ink-800">{{ $a->vehicle_number }} - {{ $a->driver_name }}</span>
                                        <x-ui.status-pill :status="$a->status" />
                                    </li>
                                @empty
                                    <li class="text-sm text-ink-500">No ambulances registered yet.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Create Ambulance Call (Bill + Invoice)</h2>
                            <p class="mt-1 text-sm text-ink-500">Record a call and its charge.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('ambulance.calls.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Ambulance</span>
                                <select name="ambulance_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Select ambulance</option>@foreach($ambulances as $a)<option value="{{ $a->id }}">{{ $a->vehicle_number }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Patient</span>
                                <select name="patient_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Select patient</option>@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Contact</span>
                                <input name="contact" placeholder="Contact" class="ui-input mt-1.5 h-11 tabular-nums">
                            </div>
                            <div>
                                <span class="ui-label">Pickup point</span>
                                <input name="pickup_point" placeholder="Pickup point" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Destination</span>
                                <input name="destination" placeholder="Destination" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Call at</span>
                                <input type="datetime-local" name="call_at" class="ui-input mt-1.5 h-11">
                            </div>
                            <div>
                                <span class="ui-label">Charge</span>
                                <input type="number" step="0.01" min="0" name="charge" placeholder="Charge" class="ui-input mt-1.5 h-11 tabular-nums" required>
                            </div>
                            <button type="submit" class="ui-btn-primary">Create Call</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Ambulance calls</h2>
                        <p class="mt-1 text-sm text-ink-500">Recorded calls and linked invoices.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $calls->total() }}</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[900px]">
                        <thead><tr><th scope="col" class="ui-th">Case</th><th scope="col" class="ui-th">Ambulance</th><th scope="col" class="ui-th">Patient</th><th scope="col" class="ui-th">Pickup</th><th scope="col" class="ui-th">Destination</th><th scope="col" class="ui-th text-right">Charge</th><th scope="col" class="ui-th">Invoice</th></tr></thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($calls as $c)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td font-medium text-ink-900">{{ $c->case_reference }}</td>
                                    <td class="ui-td">{{ $c->ambulance?->vehicle_number }}</td>
                                    <td class="ui-td">{{ $c->patient?->name ?? $c->patient_name }}</td>
                                    <td class="ui-td">{{ $c->pickup_point }}</td>
                                    <td class="ui-td">{{ $c->destination }}</td>
                                    <td class="ui-td-num">{{ number_format((float)$c->charge,2) }}</td>
                                    <td class="ui-td">@if($c->invoice_id)<a class="ui-link text-sm font-semibold" href="{{ route('billing.invoices.show', $c->invoice_id) }}">#{{ $c->invoice_id }}</a>@endif</td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-5 py-10"><x-ui.empty-state title="No ambulance calls" description="Calls will be listed here once recorded." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $calls->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
