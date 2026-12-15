<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Ambulance</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Add Ambulance / Driver</h3>
                <form method="POST" action="{{ route('ambulance.vehicles.store') }}" class="space-y-2">@csrf
                    <input name="vehicle_number" placeholder="Vehicle number" class="w-full rounded border-gray-300" required />
                    <input name="model" placeholder="Model" class="w-full rounded border-gray-300" />
                    <input name="driver_name" placeholder="Driver name" class="w-full rounded border-gray-300" />
                    <input name="driver_contact" placeholder="Driver contact" class="w-full rounded border-gray-300" />
                    <input name="note" placeholder="Note" class="w-full rounded border-gray-300" />
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Ambulance</button>
                </form>
                <ul class="mt-3 text-sm list-disc pl-5">@foreach($ambulances as $a)<li>{{ $a->vehicle_number }} - {{ $a->driver_name }} ({{ $a->status }})</li>@endforeach</ul>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Create Ambulance Call (Bill + Invoice)</h3>
                <form method="POST" action="{{ route('ambulance.calls.store') }}" class="space-y-2">@csrf
                    <select name="ambulance_id" class="w-full rounded border-gray-300" required><option value="">Select ambulance</option>@foreach($ambulances as $a)<option value="{{ $a->id }}">{{ $a->vehicle_number }}</option>@endforeach</select>
                    <select name="patient_id" class="w-full rounded border-gray-300" required><option value="">Select patient</option>@foreach($patients as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select>
                    <input name="contact" placeholder="Contact" class="w-full rounded border-gray-300" />
                    <input name="pickup_point" placeholder="Pickup point" class="w-full rounded border-gray-300" />
                    <input name="destination" placeholder="Destination" class="w-full rounded border-gray-300" />
                    <input type="datetime-local" name="call_at" class="w-full rounded border-gray-300" />
                    <input type="number" step="0.01" min="0" name="charge" placeholder="Charge" class="w-full rounded border-gray-300" required />
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Create Call</button>
                </form>
            </div>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Case</th><th class="p-2">Ambulance</th><th class="p-2">Patient</th><th class="p-2">Pickup</th><th class="p-2">Destination</th><th class="p-2">Charge</th><th class="p-2">Invoice</th></tr></thead>
        <tbody>@forelse($calls as $c)<tr class="border-t"><td class="p-2">{{ $c->case_reference }}</td><td class="p-2">{{ $c->ambulance?->vehicle_number }}</td><td class="p-2">{{ $c->patient?->name ?? $c->patient_name }}</td><td class="p-2">{{ $c->pickup_point }}</td><td class="p-2">{{ $c->destination }}</td><td class="p-2">{{ number_format((float)$c->charge,2) }}</td><td class="p-2">@if($c->invoice_id)<a class="text-indigo-600 underline" href="{{ route('billing.invoices.show', $c->invoice_id) }}">#{{ $c->invoice_id }}</a>@endif</td></tr>@empty<tr><td class="p-3" colspan="7">No ambulance calls.</td></tr>@endforelse</tbody></table></div>
        <div>{{ $calls->links() }}</div>
    </div></div>
</x-app-layout>
