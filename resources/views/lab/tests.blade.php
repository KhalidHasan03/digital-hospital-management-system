<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="ui-kicker">Laboratory</p>
                <h2 class="mt-1 text-xl font-semibold text-ink-900">{{ ucfirst($labType) }} Tests</h2>
                <p class="mt-1 text-sm text-ink-500">Manage test catalog, categories, and parameters.</p>
            </div>
            <a href="{{ route($labType.'.bills.index') }}" class="ui-btn-secondary">Bills</a>
        </div>
    </x-slot>

    <div class="space-y-4">
        @if(session('status'))
            <x-ui.banner tone="success" dismissible>{{ session('status') }}</x-ui.banner>
        @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <p class="ui-kicker">Setup</p>
                        <h3 class="text-base font-semibold text-ink-900">Add Category</h3>
                    </div>
                </div>
                <div class="ui-card-body space-y-4">
                    <form method="POST" action="{{ route($labType.'.categories.store') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        @csrf
                        <div class="min-w-0 flex-1">
                            <label class="ui-label" for="cat_name">Category name</label>
                            <input name="name" id="cat_name" class="ui-input mt-1" placeholder="Category name" required>
                        </div>
                        <label class="flex items-center gap-2 pb-2 text-sm text-ink-700">
                            <input type="checkbox" name="is_active" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" checked>
                            <span>Active</span>
                        </label>
                        <button class="ui-btn-primary">Save</button>
                    </form>
                    <div class="border-t border-ink-200 pt-3">
                        @if($categories->count())
                            <ul class="space-y-1.5 text-sm text-ink-700">
                                @foreach($categories as $c)
                                    <li class="flex items-center justify-between gap-3">
                                        <span>{{ $c->name }}</span>
                                        @if($c->is_active)
                                            <x-ui.status-pill status="active" label="Active" />
                                        @else
                                            <x-ui.status-pill status="inactive" label="Inactive" />
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-sm text-ink-500">No categories yet.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <p class="ui-kicker">Catalog</p>
                        <h3 class="text-base font-semibold text-ink-900">Add Test</h3>
                    </div>
                </div>
                <div class="ui-card-body">
                    <form method="POST" action="{{ route($labType.'.tests.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @csrf
                        <div class="sm:col-span-2">
                            <label class="ui-label" for="lab_test_category_id">Category</label>
                            <select name="lab_test_category_id" id="lab_test_category_id" class="ui-input mt-1">
                                <option value="">Category (optional)</option>
                                @foreach($categories as $c)<option value="{{$c->id}}">{{$c->name}}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ui-label" for="test_name">Test name <span class="text-danger">*</span></label>
                            <input name="name" id="test_name" class="ui-input mt-1" placeholder="Test name" required>
                        </div>
                        <div>
                            <label class="ui-label" for="test_code">Code</label>
                            <input name="code" id="test_code" class="ui-input mt-1" placeholder="Code">
                        </div>
                        <div>
                            <label class="ui-label" for="standard_charge">Charge <span class="text-danger">*</span></label>
                            <input name="standard_charge" id="standard_charge" type="number" step="0.01" min="0" class="ui-input mt-1" placeholder="0.00" required>
                        </div>
                        <div>
                            <label class="ui-label" for="report_days">Report days</label>
                            <input name="report_days" id="report_days" type="number" min="0" class="ui-input mt-1" placeholder="0">
                        </div>
                        <div class="flex items-end">
                            <label class="flex items-center gap-2 pb-2 text-sm text-ink-700">
                                <input type="checkbox" name="is_active" value="1" class="rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" checked>
                                <span>Active</span>
                            </label>
                        </div>
                        <div class="flex items-end sm:justify-end">
                            <button class="ui-btn-primary w-full sm:w-auto">Save Test</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="ui-card overflow-hidden">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Tests</p>
                    <h3 class="text-base font-semibold text-ink-900">Test catalog</h3>
                </div>
                <p class="text-sm text-ink-500 tabular-nums">{{ $tests->count() }} tests</p>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Name</th>
                            <th class="ui-th">Category</th>
                            <th class="ui-th text-right">Charge</th>
                            <th class="ui-th">Params</th>
                            <th class="ui-th">Add Param</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($tests as $t)
                            <tr class="align-top">
                                <td class="ui-td">
                                    <div class="font-medium text-ink-900">{{ $t->name }}</div>
                                    @if($t->code)<div class="text-xs text-ink-500">{{ $t->code }}</div>@endif
                                </td>
                                <td class="ui-td">{{ $t->category?->name ?? '—' }}</td>
                                <td class="ui-td-num">{{ number_format((float)$t->standard_charge,2) }}</td>
                                <td class="ui-td">
                                    @if($t->parameters->count())
                                        <div class="space-y-1 text-xs text-ink-600">
                                            @foreach($t->parameters as $p)
                                                <div><span class="font-medium text-ink-800">{{ $p->name }}</span> <span class="text-ink-500">{{ $p->reference_range }} {{ $p->unit }}</span></div>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-ink-400">—</span>
                                    @endif
                                </td>
                                <td class="ui-td">
                                    @if($labType==='pathology')
                                        <form method="POST" action="{{ route($labType.'.tests.parameters.store',$t) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input name="name" class="ui-input w-28 px-2 py-1.5 text-xs" placeholder="Param" required>
                                            <input name="reference_range" class="ui-input w-28 px-2 py-1.5 text-xs" placeholder="Range">
                                            <input name="unit" class="ui-input w-20 px-2 py-1.5 text-xs" placeholder="Unit">
                                            <button class="ui-btn-secondary px-2.5 py-1.5 text-xs">Add</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-ink-400">N/A</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8">
                                    <x-ui.empty-state title="No tests yet" description="Add a test to build the {{ $labType }} catalog." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
