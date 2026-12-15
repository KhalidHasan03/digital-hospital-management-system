<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Finance - Expense</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-x-4">
            <a class="text-indigo-600 underline" href="{{ route('finance.income.index') }}">Income</a>
            <a class="text-indigo-600 underline font-semibold" href="{{ route('finance.expense.index') }}">Expense</a>
        </div>
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold mb-3">Expense Head</h3>
                <form method="POST" action="{{ route('finance.expense-heads.store') }}" class="space-y-2">@csrf
                    <input name="name" placeholder="Head name" class="w-full rounded border-gray-300" required />
                    <input name="description" placeholder="Description" class="w-full rounded border-gray-300" />
                    <button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Head</button>
                </form>
                <ul class="mt-3 text-sm list-disc pl-5">@foreach($heads as $h)<li>{{ $h->name }}</li>@endforeach</ul>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg p-6 md:col-span-2">
                <h3 class="font-semibold mb-3">Add Expense</h3>
                <form method="POST" action="{{ route('finance.expense.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-2">@csrf
                    <select name="expense_head_id" class="rounded border-gray-300" required><option value="">Head</option>@foreach($heads as $h)<option value="{{ $h->id }}">{{ $h->name }}</option>@endforeach</select>
                    <input name="name" placeholder="Name" class="rounded border-gray-300" required />
                    <input name="invoice_no" placeholder="Invoice no" class="rounded border-gray-300" />
                    <input type="date" name="date" value="{{ now()->toDateString() }}" class="rounded border-gray-300" required />
                    <input type="number" step="0.01" min="0.01" name="amount" placeholder="Amount" class="rounded border-gray-300" required />
                    <input type="file" name="attachment" class="rounded border-gray-300" />
                    <input name="note" placeholder="Note" class="rounded border-gray-300 md:col-span-2" />
                    <div class="md:col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Expense</button></div>
                </form>
            </div>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto"><table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-2 text-left">Date</th><th class="p-2">Head</th><th class="p-2">Name</th><th class="p-2">Invoice</th><th class="p-2">Amount</th><th class="p-2">Attachment</th></tr></thead>
        <tbody>@forelse($entries as $e)<tr class="border-t"><td class="p-2">{{ $e->date?->format('Y-m-d') }}</td><td class="p-2">{{ $e->head?->name }}</td><td class="p-2">{{ $e->name }}</td><td class="p-2">{{ $e->invoice_no }}</td><td class="p-2">{{ number_format((float)$e->amount,2) }}</td><td class="p-2">@if($e->attachment_path)<a class="text-indigo-600 underline" href="{{ asset('storage/'.$e->attachment_path) }}" target="_blank">View</a>@endif</td></tr>@empty<tr><td class="p-3" colspan="6">No expense entries.</td></tr>@endforelse</tbody></table></div>
        <div>{{ $entries->links() }}</div>
    </div></div>
</x-app-layout>
