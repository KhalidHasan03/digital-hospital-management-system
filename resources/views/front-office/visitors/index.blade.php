<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Front Office - Visitors</h2>@can('front-office.add')<a href="{{ route('front-office.visitors.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded">Log Visitor</a>@endcan</div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        <div class="bg-white shadow-sm sm:rounded-lg p-4 text-sm space-x-4">
            <a class="text-indigo-600 underline font-semibold" href="{{ route('front-office.visitors.index') }}">Visitors</a>
            <a class="text-indigo-600 underline" href="{{ route('front-office.phone-calls.index') }}">Phone Calls</a>
            <a class="text-indigo-600 underline" href="{{ route('front-office.postal.index') }}">Postal</a>
            <a class="text-indigo-600 underline" href="{{ route('front-office.complaints.index') }}">Complaints</a>
        </div>
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        <div class="bg-white shadow-sm rounded overflow-x-auto"><table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-3">Name</th><th class="p-3">Phone</th><th class="p-3">Purpose</th><th class="p-3">Patient</th><th class="p-3">In</th><th class="p-3">Out</th><th class="p-3"></th></tr></thead>
        <tbody>@foreach($visitors as $visitor)<tr class="border-b"><td class="p-3">{{ $visitor->name }}</td><td class="p-3">{{ $visitor->phone }}</td><td class="p-3">{{ $visitor->purpose }}</td><td class="p-3">{{ $visitor->patient?->name }}</td><td class="p-3">{{ optional($visitor->visited_at)->format('Y-m-d H:i') }}</td><td class="p-3">{{ optional($visitor->out_at)->format('Y-m-d H:i') }}</td><td class="p-3">@if(!$visitor->out_at)@can('front-office.edit')<form method="POST" action="{{ route('front-office.visitors.out', $visitor) }}">@csrf @method('PATCH')<button class="text-indigo-600">Mark out</button></form>@endcan @endif</td></tr>@endforeach</tbody></table></div>
        {{ $visitors->links() }}
    </div></div>
</x-app-layout>
