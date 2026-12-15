<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Referrals & Commissions</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Referral Persons</h3>
                <form method="POST" action="{{ route('referrals.persons.store') }}" class="space-y-2">@csrf
                    <input name="name" placeholder="Name" class="w-full rounded border-gray-300" required />
                    <input name="phone" placeholder="Phone" class="w-full rounded border-gray-300" />
                    <input type="number" step="0.01" min="0" max="100" name="commission_percent" placeholder="Commission %" class="w-full rounded border-gray-300" required />
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Person</button>
                </form>
                <ul class="mt-3 text-sm list-disc pl-5">@foreach($persons as $p)<li>{{ $p->name }} - {{ $p->commission_percent }}%</li>@endforeach</ul>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Generate Commission (paid invoices)</h3>
                <form method="POST" action="{{ route('referrals.commissions.store') }}" class="space-y-2">@csrf
                    <select name="invoice_id" class="w-full rounded border-gray-300" required><option value="">Select paid invoice</option>@foreach($invoices as $i)<option value="{{ $i->id }}">{{ $i->invoice_no }} - {{ number_format((float)$i->net_amount,2) }}</option>@endforeach</select>
                    <select name="referral_person_id" class="w-full rounded border-gray-300" required><option value="">Referral person</option>@foreach($persons as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->commission_percent }}%)</option>@endforeach</select>
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Generate</button>
                </form>
            </div>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Person</th><th class="p-2">Invoice</th><th class="p-2">Amount</th><th class="p-2">%</th><th class="p-2">Commission</th><th class="p-2">Status</th><th class="p-2">Action</th></tr></thead>
        <tbody>@forelse($records as $r)<tr class="border-t"><td class="p-2">{{ $r->referralPerson?->name }}</td><td class="p-2">{{ $r->invoice?->invoice_no }}</td><td class="p-2">{{ number_format((float)$r->invoice_amount,2) }}</td><td class="p-2">{{ $r->commission_percent }}%</td><td class="p-2">{{ number_format((float)$r->commission_amount,2) }}</td><td class="p-2">{{ $r->status }}</td><td class="p-2">@if($r->status!=='paid')<form method="POST" action="{{ route('referrals.commissions.paid', $r) }}">@csrf @method('PATCH')<button class="text-green-700 underline">Mark Paid</button></form>@else<span class="text-xs text-gray-500">{{ $r->paid_at?->format('Y-m-d') }}</span>@endif</td></tr>@empty<tr><td class="p-3" colspan="7">No commission records.</td></tr>@endforelse</tbody></table></div>
        <div>{{ $records->links() }}</div>
    </div></div>
</x-app-layout>
