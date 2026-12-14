<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Log Visitor</h2></x-slot>
    <div class="py-6"><div class="max-w-3xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->any())<div class="mb-4 p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ route('front-office.visitors.store') }}" class="grid grid-cols-2 gap-4">@csrf
            <label>Name*<input name="name" value="{{ old('name') }}" class="border rounded w-full p-2" required></label>
            <label>Phone<input name="phone" value="{{ old('phone') }}" class="border rounded w-full p-2"></label>
            <label>Purpose<input name="purpose" value="{{ old('purpose') }}" class="border rounded w-full p-2"></label>
            <label>Related To<input name="related_to" value="{{ old('related_to') }}" class="border rounded w-full p-2"></label>
            <label class="col-span-2">Patient (optional)<select name="patient_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($patients as $p)<option value="{{$p->id}}" @selected(old('patient_id')==$p->id)>{{$p->patient_no}} - {{$p->name}}</option>@endforeach</select></label>
            <label>Visited At*<input type="datetime-local" name="visited_at" value="{{ old('visited_at', now()->format('Y-m-d\TH:i')) }}" class="border rounded w-full p-2" required></label>
            <label>Out At<input type="datetime-local" name="out_at" value="{{ old('out_at') }}" class="border rounded w-full p-2"></label>
            <label class="col-span-2">Notes<textarea name="notes" class="border rounded w-full p-2">{{ old('notes') }}</textarea></label>
            <div class="col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save</button></div>
        </form>
    </div></div></div>
</x-app-layout>
