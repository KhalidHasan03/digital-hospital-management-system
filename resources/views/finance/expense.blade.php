<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="ui-kicker">Finance</p>
                <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Expense</h1>
                <p class="mt-1 text-sm text-ink-500">Record expense entries and manage expense heads.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('finance.add')
                    <button type="button" class="ui-btn-secondary" @click="$dispatch('open-modal', 'add-expense-head')">Add Head</button>
                    <button type="button" class="ui-btn-primary" @click="$dispatch('open-modal', 'add-expense')">Add Expense</button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="space-y-4" x-data>
        <div class="ui-card p-2">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('finance.income.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('finance.income.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Income</a>
                <a href="{{ route('finance.expense.index') }}" class="inline-flex items-center rounded-lg px-4 py-2 text-sm font-semibold {{ request()->routeIs('finance.expense.*') ? 'bg-brand-50 text-brand-800 ring-1 ring-brand-200' : 'text-ink-600 hover:bg-slate-50' }}">Expense</a>
            </div>
        </div>

        @if(session('status'))
            <div class="rounded-xl border border-success-ring bg-success-soft px-4 py-3 text-sm text-success">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-xl border border-danger-ring bg-danger-soft px-4 py-3 text-sm text-danger">{{ $errors->first() }}</div>
        @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[320px_minmax(0,1fr)]">
            <div class="ui-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Expense Heads</h2>
                        <p class="mt-1 text-xs text-ink-500">Categories used for expense entries.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $heads->count() }}</span>
                </div>
                <div class="mt-4 space-y-2">
                    @forelse($heads as $h)
                        <div class="rounded-lg border border-ink-100 bg-slate-50/70 px-3 py-2">
                            <p class="text-sm font-medium text-ink-800">{{ $h->name }}</p>
                            @if($h->description)<p class="mt-0.5 text-xs text-ink-500">{{ $h->description }}</p>@endif
                        </div>
                    @empty
                        <p class="text-sm text-ink-500">No expense heads yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-200 px-4 py-3 sm:px-5">
                    <div>
                        <h2 class="text-sm font-semibold text-ink-900">Expense entries</h2>
                        <p class="text-xs text-ink-500">Recorded expense transactions.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $entries->total() }} total</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[860px]">
                        <thead>
                            <tr>
                                <th scope="col" class="ui-th">Date</th>
                                <th scope="col" class="ui-th">Head</th>
                                <th scope="col" class="ui-th">Name</th>
                                <th scope="col" class="ui-th">Invoice</th>
                                <th scope="col" class="ui-th text-right">Amount</th>
                                <th scope="col" class="ui-th">Attachment</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($entries as $e)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td whitespace-nowrap tabular-nums text-ink-600">{{ $e->date?->format('Y-m-d') ?: '—' }}</td>
                                    <td class="ui-td text-ink-700">{{ $e->head?->name ?: '—' }}</td>
                                    <td class="ui-td font-medium text-ink-900">{{ $e->name }}</td>
                                    <td class="ui-td text-ink-600">{{ $e->invoice_no ?: '—' }}</td>
                                    <td class="ui-td whitespace-nowrap text-right font-semibold text-ink-900 tabular-nums">{{ config('hospital.currency', 'Rs.') }} {{ number_format((float) $e->amount, 2) }}</td>
                                    <td class="ui-td">
                                        @if($e->attachment_path)
                                            <a class="text-sm font-medium text-brand-700 hover:text-brand-800" href="{{ asset('storage/'.$e->attachment_path) }}" target="_blank">View</a>
                                        @else
                                            <span class="text-ink-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10">
                                        <x-ui.empty-state title="No expense entries" description="Add an expense head and record your first expense entry.">
                                            @can('finance.add')
                                                <x-slot name="actions"><button type="button" class="ui-btn-primary" @click="$dispatch('open-modal', 'add-expense')">Add Expense</button></x-slot>
                                            @endcan
                                        </x-ui.empty-state>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($entries->hasPages())
                    <div class="border-t border-ink-200 px-4 py-3 sm:px-5">{{ $entries->links() }}</div>
                @endif
            </div>
        </div>

        @can('finance.add')
            <x-modal name="add-expense-head" maxWidth="lg" focusable>
                <div class="border-b border-ink-100 px-6 py-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="ui-kicker">Finance</p>
                            <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink-900">Add Expense Head</h2>
                            <p class="mt-1 text-sm text-ink-500">Create a category for expense entries.</p>
                        </div>
                        <button type="button" class="ui-icon-btn -mr-1" x-on:click="$dispatch('close')" aria-label="Close"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18 18 6M6 6l12 12"/></svg></button>
                    </div>
                </div>
                <div class="px-6 py-5">
                    <form method="POST" action="{{ route('finance.expense-heads.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="ui-label" for="expense_head_name">Head name <span class="text-danger">*</span></label>
                            <input id="expense_head_name" name="name" class="ui-input mt-1.5" required />
                        </div>
                        <div>
                            <label class="ui-label" for="expense_head_description">Description</label>
                            <input id="expense_head_description" name="description" class="ui-input mt-1.5" />
                        </div>
                        <div class="flex items-center justify-end gap-3 border-t border-ink-200 pt-4">
                            <button type="button" class="ui-btn-secondary" x-on:click="$dispatch('close')">Cancel</button>
                            <button class="ui-btn-primary">Save Head</button>
                        </div>
                    </form>
                </div>
            </x-modal>

            <x-modal name="add-expense" maxWidth="3xl" focusable>
                <div class="border-b border-ink-100 px-6 py-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="ui-kicker">Finance</p>
                            <h2 class="mt-1 text-lg font-semibold tracking-tight text-ink-900">Add Expense</h2>
                            <p class="mt-1 text-sm text-ink-500">Record a new expense transaction.</p>
                        </div>
                        <button type="button" class="ui-icon-btn -mr-1" x-on:click="$dispatch('close')" aria-label="Close"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M6 18 18 6M6 6l12 12"/></svg></button>
                    </div>
                </div>
                <div class="px-6 py-5">
                    <form method="POST" action="{{ route('finance.expense.store') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <label class="ui-label" for="expense_head_id">Head <span class="text-danger">*</span></label>
                                <div class="relative mt-1.5">
                                    <select id="expense_head_id" name="expense_head_id" class="ui-input ui-select-custom h-11 pr-10" required>
                                        <option value="">Select head</option>
                                        @foreach($heads as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach
                                    </select>
                                    <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-400"><x-icons.chevron-down class="h-4 w-4" /></span>
                                </div>
                            </div>
                            <div>
                                <label class="ui-label" for="expense_name">Name <span class="text-danger">*</span></label>
                                <input id="expense_name" name="name" class="ui-input mt-1.5 h-11" required />
                            </div>
                            <div>
                                <label class="ui-label" for="expense_invoice_no">Invoice no</label>
                                <input id="expense_invoice_no" name="invoice_no" class="ui-input mt-1.5 h-11" />
                            </div>
                            <div>
                                <label class="ui-label" for="expense_date">Date <span class="text-danger">*</span></label>
                                <input id="expense_date" type="date" name="date" value="{{ now()->toDateString() }}" class="ui-input mt-1.5 h-11" required />
                            </div>
                            <div>
                                <label class="ui-label" for="expense_amount">Amount <span class="text-danger">*</span></label>
                                <input id="expense_amount" type="number" step="0.01" min="0.01" name="amount" class="ui-input mt-1.5 h-11 tabular-nums" required />
                            </div>
                            <div>
                                <label class="ui-label" for="expense_attachment">Attachment</label>
                                <input id="expense_attachment" type="file" name="attachment" class="ui-input mt-1.5 h-11 py-1.5 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-brand-800" />
                            </div>
                            <div class="md:col-span-2">
                                <label class="ui-label" for="expense_note">Note</label>
                                <input id="expense_note" name="note" class="ui-input mt-1.5 h-11" />
                            </div>
                        </div>
                        <div class="flex items-center justify-end gap-3 border-t border-ink-200 pt-4">
                            <button type="button" class="ui-btn-secondary" x-on:click="$dispatch('close')">Cancel</button>
                            <button class="ui-btn-primary">Save Expense</button>
                        </div>
                    </form>
                </div>
            </x-modal>
        @endcan
    </div>
</x-app-layout>
