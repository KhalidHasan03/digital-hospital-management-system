<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Blood Bank</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Blood Donors &amp; Stock</h1>
            <p class="mt-1 text-sm text-ink-500">Maintain groups, components, donors and available bags.</p>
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
                            <h2 class="text-base font-semibold text-ink-900">Setup</h2>
                            <p class="mt-1 text-sm text-ink-500">Add blood groups and components.</p>
                        </div>
                    </div>
                    <div class="ui-card-body space-y-5">
                        <div>
                            <h3 class="ui-kicker">Add Blood Group</h3>
                            <form method="POST" action="{{ route('blood-bank.groups.store') }}" class="mt-2 flex gap-2">@csrf
                                <input name="name" placeholder="A+" class="ui-input h-10 text-sm" required>
                                <button type="submit" class="ui-btn-primary">Add</button>
                            </form>
                        </div>
                        <div class="border-t border-ink-100 pt-5">
                            <h3 class="ui-kicker">Add Component</h3>
                            <form method="POST" action="{{ route('blood-bank.components.store') }}" class="mt-2 flex gap-2">@csrf
                                <input name="name" placeholder="Whole Blood" class="ui-input h-10 text-sm" required>
                                <button type="submit" class="ui-btn-primary">Add</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Add Donor</h2>
                            <p class="mt-1 text-sm text-ink-500">Register a donor and their blood group.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('blood-bank.donors.store') }}" class="space-y-3">
                            @csrf
                            <div>
                                <span class="ui-label">Donor name</span>
                                <input name="name" placeholder="Donor name" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div>
                                <span class="ui-label">Blood group</span>
                                <select name="blood_group_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Blood group</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Phone</span>
                                <input name="phone" placeholder="Phone" class="ui-input mt-1.5 h-11 tabular-nums">
                            </div>
                            <label class="inline-flex items-center gap-2 text-sm text-ink-700"><input type="checkbox" name="is_active" value="1" checked class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25"> Active</label>
                            <div class="flex items-center justify-end border-t border-ink-200 pt-4">
                                <button type="submit" class="ui-btn-primary">Save Donor</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Record Donation / Add Bag</h2>
                        <p class="mt-1 text-sm text-ink-500">Add a collected bag to stock.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route('blood-bank.donations.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-3">
                        @csrf
                        <div>
                            <span class="ui-label">Donor</span>
                            <select name="blood_donor_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Donor</option>@foreach($donors as $d)<option value="{{ $d->id }}">{{ $d->name }} ({{ $d->bloodGroup?->name }})</option>@endforeach</select>
                        </div>
                        <div>
                            <span class="ui-label">Component</span>
                            <select name="blood_component_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Component</option>@foreach($components as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                        </div>
                        <div>
                            <span class="ui-label">Bag No</span>
                            <input name="bag_no" placeholder="Bag No" class="ui-input mt-1.5 h-11" required>
                        </div>
                        <div>
                            <span class="ui-label">Donated at</span>
                            <input type="date" name="donated_at" value="{{ now()->toDateString() }}" class="ui-input mt-1.5 h-11" required>
                        </div>
                        <div>
                            <span class="ui-label">Expiry date</span>
                            <input type="date" name="expiry_date" value="{{ now()->addDays(35)->toDateString() }}" class="ui-input mt-1.5 h-11" required>
                        </div>
                        <div>
                            <span class="ui-label">Quantity (ml)</span>
                            <input type="number" step="1" name="quantity_ml" value="450" class="ui-input mt-1.5 h-11 tabular-nums">
                        </div>
                        <div class="flex items-center justify-end border-t border-ink-200 pt-4 md:col-span-3">
                            <button type="submit" class="ui-btn-primary">Save Donation</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Recent Bags / Stock</h2>
                        <p class="mt-1 text-sm text-ink-500">Latest recorded bags and their status.</p>
                    </div>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[820px]">
                        <thead><tr><th scope="col" class="ui-th">Bag</th><th scope="col" class="ui-th">Group</th><th scope="col" class="ui-th">Component</th><th scope="col" class="ui-th">Expiry</th><th scope="col" class="ui-th">Status</th><th scope="col" class="ui-th">Donor</th></tr></thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($bags as $b)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td font-medium text-ink-900">{{ $b->bag_no }}</td>
                                    <td class="ui-td"><span class="ui-pill ui-pill-info">{{ $b->bloodGroup?->name }}</span></td>
                                    <td class="ui-td">{{ $b->component?->name }}</td>
                                    <td class="ui-td whitespace-nowrap tabular-nums">{{ $b->expiry_date?->format('Y-m-d') }}</td>
                                    <td class="ui-td"><x-ui.status-pill :status="$b->status" /></td>
                                    <td class="ui-td">{{ $b->donation?->donor?->name }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10"><x-ui.empty-state title="No bags in stock" description="Record a donation to add bags to stock." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-5 py-3">
                    <a href="{{ route('blood-bank.index') }}" class="ui-link text-sm font-semibold">Back to issues</a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
