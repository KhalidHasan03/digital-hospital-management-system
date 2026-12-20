<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Blood Bank</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Issue Blood</h1>
            <p class="mt-1 text-sm text-ink-500">Select a patient and the bags to issue against an invoice.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Issue details</h2>
                        <p class="mt-1 text-sm text-ink-500">Choose available bags and set per-bag charges.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    @if($errors->any())
                        <x-ui.banner tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.banner>
                    @endif
                    <form method="POST" action="{{ route('blood-bank.issues.store') }}" class="space-y-5">
                        @csrf
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <label class="ui-label">Patient
                                <select name="patient_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required onchange="window.location='{{ route('blood-bank.issues.create') }}?patient_id='+this.value">
                                    <option value="">Select</option>
                                    @foreach($patients as $p)<option value="{{ $p->id }}" @selected(old('patient_id',$selectedPatient)==$p->id)>{{ $p->name }} ({{ $p->uhid }})</option>@endforeach
                                </select>
                            </label>
                            <label class="ui-label">Case (optional)
                                <select name="case_reference_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10">
                                    <option value="">None</option>
                                    @foreach($openCases as $c)<option value="{{ $c->id }}" @selected(old('case_reference_id')==$c->id)>{{ $c->case_no }} ({{ $c->case_type }})</option>@endforeach
                                </select>
                            </label>
                            <label class="ui-label">Doctor (optional)
                                <select name="doctor_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10">
                                    <option value="">None</option>
                                    @foreach($doctors as $d)<option value="{{ $d->id }}" @selected(old('doctor_id')==$d->id)>{{ $d->name }}</option>@endforeach
                                </select>
                            </label>
                            <label class="ui-label">Issue Date
                                <input type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}" class="ui-input mt-1.5 h-11" required>
                            </label>
                            <label class="ui-label">Discount %
                                <input type="number" step="0.01" min="0" max="100" name="discount_percent" value="{{ old('discount_percent','0') }}" class="ui-input mt-1.5 h-11 tabular-nums">
                            </label>
                            <label class="ui-label">Default Charge (per bag)
                                <input type="number" step="0.01" min="0" name="default_amount" value="{{ old('default_amount','0') }}" class="ui-input mt-1.5 h-11 tabular-nums">
                            </label>
                        </div>

                        <div>
                            <h2 class="ui-kicker">Available Bags (select to issue)</h2>
                            <div class="mt-2 overflow-hidden rounded-xl border border-ink-200">
                                <div class="ui-table-wrap">
                                    <table class="ui-table min-w-[720px]">
                                        <thead><tr><th scope="col" class="ui-th"><span class="sr-only">Select</span></th><th scope="col" class="ui-th">Bag</th><th scope="col" class="ui-th">Group</th><th scope="col" class="ui-th">Component</th><th scope="col" class="ui-th">Expiry</th><th scope="col" class="ui-th text-right">Charge</th></tr></thead>
                                        <tbody class="divide-y divide-ink-100 bg-white">
                                            @forelse($bags as $idx => $bag)
                                                <tr class="hover:bg-slate-50/70">
                                                    <td class="ui-td"><input type="checkbox" name="items[{{ $idx }}][blood_bag_id]" value="{{ $bag->id }}" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25"></td>
                                                    <td class="ui-td font-medium text-ink-900">{{ $bag->bag_no }}</td>
                                                    <td class="ui-td"><span class="ui-pill ui-pill-info">{{ $bag->bloodGroup?->name }}</span></td>
                                                    <td class="ui-td">{{ $bag->component?->name }}</td>
                                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $bag->expiry_date?->format('Y-m-d') }}</td>
                                                    <td class="ui-td"><input type="number" step="0.01" min="0" name="items[{{ $idx }}][amount]" value="{{ old('default_amount','0') }}" class="ui-input ml-auto h-9 w-28 tabular-nums"></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="6" class="px-5 py-10"><x-ui.empty-state title="No available bags" description="Record donations to add bags available for issue." /></td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <label class="ui-label">Notes
                            <textarea name="notes" rows="3" class="ui-input mt-1.5">{{ old('notes') }}</textarea>
                        </label>
                        <div class="flex flex-wrap items-center justify-end gap-3 border-t border-ink-200 pt-4">
                            <a href="{{ route('blood-bank.index') }}" class="ui-btn-secondary">Cancel</a>
                            <button type="submit" class="ui-btn-primary">Issue Blood</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
