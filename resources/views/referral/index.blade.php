<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Finance</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Referrals &amp; Commissions</h1>
            <p class="mt-1 text-sm text-ink-500">Manage referral persons and commission payouts.</p>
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
                            <h2 class="text-base font-semibold text-ink-900">Referral Persons</h2>
                            <p class="mt-1 text-sm text-ink-500">Register referral sources and their commission rate.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('referrals.persons.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Name</span>
                                <input name="name" placeholder="Name" class="ui-input mt-1.5 h-11" required>
                            </div>
                            <div>
                                <span class="ui-label">Phone</span>
                                <input name="phone" placeholder="Phone" class="ui-input mt-1.5 h-11 tabular-nums">
                            </div>
                            <div>
                                <span class="ui-label">Commission %</span>
                                <input type="number" step="0.01" min="0" max="100" name="commission_percent" placeholder="Commission %" class="ui-input mt-1.5 h-11 tabular-nums" required>
                            </div>
                            <button type="submit" class="ui-btn-primary">Save Person</button>
                        </form>
                        <div class="mt-4 border-t border-ink-100 pt-4">
                            <p class="ui-kicker">Registered persons</p>
                            <ul class="mt-2 space-y-2 text-sm">
                                @forelse($persons as $p)
                                    <li class="flex items-center justify-between gap-3 rounded-lg border border-ink-100 bg-slate-50/70 px-3 py-2">
                                        <span class="font-medium text-ink-800">{{ $p->name }}</span>
                                        <span class="ui-pill ui-pill-neutral tabular-nums">{{ $p->commission_percent }}%</span>
                                    </li>
                                @empty
                                    <li class="text-sm text-ink-500">No referral persons registered yet.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>

                <div class="ui-card">
                    <div class="ui-card-header">
                        <div>
                            <h2 class="text-base font-semibold text-ink-900">Generate Commission (paid invoices)</h2>
                            <p class="mt-1 text-sm text-ink-500">Create a commission record from a paid invoice.</p>
                        </div>
                    </div>
                    <div class="ui-card-body">
                        <form method="POST" action="{{ route('referrals.commissions.store') }}" class="space-y-3">@csrf
                            <div>
                                <span class="ui-label">Invoice</span>
                                <select name="invoice_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Select paid invoice</option>@foreach($invoices as $i)<option value="{{ $i->id }}">{{ $i->invoice_no }} - {{ number_format((float)$i->net_amount,2) }}</option>@endforeach</select>
                            </div>
                            <div>
                                <span class="ui-label">Referral person</span>
                                <select name="referral_person_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10" required><option value="">Referral person</option>@foreach($persons as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->commission_percent }}%)</option>@endforeach</select>
                            </div>
                            <button type="submit" class="ui-btn-primary">Generate</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="ui-card overflow-hidden">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Commission records</h2>
                        <p class="mt-1 text-sm text-ink-500">Generated commissions and their payment status.</p>
                    </div>
                    <span class="ui-pill ui-pill-neutral tabular-nums">{{ $records->total() }}</span>
                </div>
                <div class="ui-table-wrap">
                    <table class="ui-table min-w-[940px]">
                        <thead><tr><th scope="col" class="ui-th">Person</th><th scope="col" class="ui-th">Invoice</th><th scope="col" class="ui-th text-right">Amount</th><th scope="col" class="ui-th text-right">%</th><th scope="col" class="ui-th text-right">Commission</th><th scope="col" class="ui-th">Status</th><th scope="col" class="ui-th">Action</th></tr></thead>
                        <tbody class="divide-y divide-ink-100 bg-white">
                            @forelse($records as $r)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="ui-td font-medium text-ink-900">{{ $r->referralPerson?->name }}</td>
                                    <td class="ui-td">{{ $r->invoice?->invoice_no }}</td>
                                    <td class="ui-td-num">{{ number_format((float)$r->invoice_amount,2) }}</td>
                                    <td class="ui-td-num">{{ $r->commission_percent }}%</td>
                                    <td class="ui-td-num font-semibold">{{ number_format((float)$r->commission_amount,2) }}</td>
                                    <td class="ui-td"><x-ui.status-pill :status="$r->status" /></td>
                                    <td class="ui-td whitespace-nowrap">
                                        @if($r->status!=='paid')
                                            <form method="POST" action="{{ route('referrals.commissions.paid', $r) }}">@csrf @method('PATCH')
                                                <button type="submit" class="ui-btn-secondary px-3 py-1.5 text-xs">Mark Paid</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-ink-500 tabular-nums">{{ $r->paid_at?->format('Y-m-d') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-5 py-10"><x-ui.empty-state title="No commission records" description="Generated commissions will be listed here." /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-ink-200 px-4 py-3">{{ $records->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
