<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Front Office - Phone Call Log</h2></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-x-4">
            <a class="text-indigo-600 underline" href="{{ route('front-office.visitors.index') }}">Visitors</a>
            <a class="text-indigo-600 underline font-semibold" href="{{ route('front-office.phone-calls.index') }}">Phone Calls</a>
            <a class="text-indigo-600 underline" href="{{ route('front-office.postal.index') }}">Postal</a>
            <a class="text-indigo-600 underline" href="{{ route('front-office.complaints.index') }}">Complaints</a>
        </div>
        @if(session('status'))<div class="bg-green-50 text-green-800 p-3 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="bg-red-50 text-red-800 p-3 rounded text-sm">{{ $errors->first() }}</div>@endif
        <div class="bg-white shadow-sm sm:rounded-lg p-6">
            <form method="POST" action="{{ route('front-office.phone-calls.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">@csrf
                <input name="name" placeholder="Name" class="rounded border-gray-300" />
                <input name="phone" placeholder="Phone" class="rounded border-gray-300" />
                <input type="date" name="call_date" value="{{ now()->toDateString() }}" class="rounded border-gray-300" required />
                <select name="call_type" class="rounded border-gray-300" required><option value="incoming">Incoming</option><option value="outgoing">Outgoing</option></select>
                <input name="duration" placeholder="Duration" class="rounded border-gray-300" />
                <input name="subject" placeholder="Subject" class="rounded border-gray-300 md:col-span-2" />
                <input name="note" placeholder="Note" class="rounded border-gray-300" />
                <div class="md:col-span-4"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save</button></div>
            </form>
        </div>
        <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
            <table class="min-w-full text-sm"><thead class="bg-gray-50"><tr><th class="p-3 text-left">Date</th><th class="p-3 text-left">Type</th><th class="p-3 text-left">Name</th><th class="p-3 text-left">Phone</th><th class="p-3 text-left">Subject</th><th class="p-3">Note</th></tr></thead>
            <tbody>@forelse($logs as $log)<tr class="border-t"><td class="p-3">{{ $log->call_date?->format('Y-m-d') }}</td><td class="p-3">{{ $log->call_type }}</td><td class="p-3">{{ $log->name }}</td><td class="p-3">{{ $log->phone }}</td><td class="p-3">{{ $log->subject }}</td><td class="p-3">{{ $log->note }}</td></tr>@empty<tr><td class="p-4" colspan="6">No call logs.</td></tr>@endforelse</tbody></table>
        </div>
        <div>{{ $logs->links() }}</div>
    </div></div>
</x-app-layout>
