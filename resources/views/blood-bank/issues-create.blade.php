<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Issue Blood</h2></x-slot>
    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if($errors->any()) <div class="mb-4 text-red-700 text-sm">{{ $errors->first() }}</div> @endif
                <form method="POST" action="{{ route('blood-bank.issues.store') }}" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <label class="block text-sm">Patient
                            <select name="patient_id" class="mt-1 w-full rounded border-gray-300" required onchange="window.location='{{ route('blood-bank.issues.create') }}?patient_id='+this.value">
                                <option value="">Select</option>
                                @foreach($patients as $p)<option value="{{ $p->id }}" @selected(old('patient_id',$selectedPatient)==$p->id)>{{ $p->name }} ({{ $p->uhid }})</option>@endforeach
                            </select>
                        </label>
                        <label class="block text-sm">Case (optional)
                            <select name="case_reference_id" class="mt-1 w-full rounded border-gray-300">
                                <option value="">None</option>
                                @foreach($openCases as $c)<option value="{{ $c->id }}" @selected(old('case_reference_id')==$c->id)>{{ $c->case_no }} ({{ $c->case_type }})</option>@endforeach
                            </select>
                        </label>
                        <label class="block text-sm">Doctor (optional)
                            <select name="doctor_id" class="mt-1 w-full rounded border-gray-300">
                                <option value="">None</option>
                                @foreach($doctors as $d)<option value="{{ $d->id }}" @selected(old('doctor_id')==$d->id)>{{ $d->name }}</option>@endforeach
                            </select>
                        </label>
                        <label class="block text-sm">Issue Date <input type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}" class="mt-1 w-full rounded border-gray-300" required></label>
                        <label class="block text-sm">Discount % <input type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ old('discount_percent','0') }}" class="mt-1 w-full rounded border-gray-300"></label>
                        <label class="block text-sm">Default Charge (per bag) <input type="number" step="0.01" min="0" name="default_amount" value="{{ old('default_amount','0') }}" class="mt-1 w-full rounded border-gray-300"></label>
                    </div>
                    <div>
                        <div class="text-sm font-medium mb-2">Available Bags (select to issue)</div>
                        <table class="min-w-full text-sm">
                            <thead><tr class="border-b"><th></th><th class="text-left">Bag</th><th class="text-left">Group</th><th class="text-left">Component</th><th class="text-left">Expiry</th><th class="text-left">Charge</th></tr></thead>
                            <tbody>
                            @forelse($bags as $idx => $bag)
                                <tr class="border-b">
                                    <td class="py-2"><input type="checkbox" name="items[{{ $idx }}][blood_bag_id]" value="{{ $bag->id }}"></td>
                                    <td>{{ $bag->bag_no }}</td>
                                    <td>{{ $bag->bloodGroup?->name }}</td>
                                    <td>{{ $bag->component?->name }}</td>
                                    <td>{{ $bag->expiry_date?->format('Y-m-d') }}</td>
                                    <td><input type="number" step="0.01" min="0" name="items[{{ $idx }}][amount]" value="{{ old('default_amount','0') }}" class="w-28 rounded border-gray-300"></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-2 text-gray-500">No available bags.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    <label class="block text-sm">Notes <textarea name="notes" class="mt-1 w-full rounded border-gray-300">{{ old('notes') }}</textarea></label>
                    <div class="flex gap-3"><x-primary-button>Issue Blood</x-primary-button><a href="{{ route('blood-bank.index') }}" class="underline text-sm text-gray-600">Cancel</a></div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
