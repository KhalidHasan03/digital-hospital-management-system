<x-app-layout>
    <x-slot name="header"><div class="flex justify-between items-center"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Doctor Schedules</h2><a href="{{ route('masters.index') }}" class="text-indigo-600">Back</a></div></x-slot>
    <div class="py-6"><div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
        @if(session('status'))<div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="p-3 bg-red-100 text-red-800 rounded"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <div class="bg-white p-4 shadow-sm rounded">
            <form method="POST" action="{{ route('masters.doctor-schedules.store') }}" class="grid grid-cols-6 gap-3">@csrf
                <label class="col-span-2">Doctor<select name="doctor_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($doctors as $d)<option value="{{$d->id}}">{{$d->name}}</option>@endforeach</select></label>
                <label>Weekday<select name="weekday" class="border rounded w-full p-2">@foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $i=>$day)<option value="{{$i}}">{{$day}}</option>@endforeach</select></label>
                <label>Shift<select name="shift_id" class="border rounded w-full p-2" required><option value="">Select</option>@foreach($shifts as $s)<option value="{{$s->id}}">{{$s->name}} ({{$s->start_time}}-{{$s->end_time}})</option>@endforeach</select></label>
                <label>Slot (min)<input name="slot_minutes" type="number" min="5" max="120" value="15" class="border rounded w-full p-2" required></label>
                <label>Max Patients<input name="max_patients" type="number" min="1" value="20" class="border rounded w-full p-2" required></label>
                <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
                <div class="col-span-6"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save Schedule</button></div>
            </form>
        </div>
        <div class="bg-white p-4 shadow-sm rounded overflow-x-auto">
            <table class="min-w-full text-sm"><thead><tr class="border-b text-left"><th class="p-2">Doctor</th><th class="p-2">Weekday</th><th class="p-2">Shift</th><th class="p-2">Slot</th><th class="p-2">Max</th><th class="p-2">Active</th><th class="p-2"></th></tr></thead>
            <tbody>@foreach($schedules as $s)<tr class="border-b"><td class="p-2">{{ $s->doctor?->name }}</td><td class="p-2">{{ ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$s->weekday] ?? $s->weekday }}</td><td class="p-2">{{ $s->shift?->name }}</td><td class="p-2">{{ $s->slot_minutes }}</td><td class="p-2">{{ $s->max_patients }}</td><td class="p-2">{{ $s->is_active ? 'Yes' : 'No' }}</td><td class="p-2"><form method="POST" action="{{ route('masters.doctor-schedules.destroy',$s) }}">@csrf @method('DELETE')<button class="text-red-600" onclick="return confirm('Delete?')">Delete</button></form></td></tr>@endforeach</tbody></table>
            <div class="mt-3">{{ $schedules->links() }}</div>
        </div>
    </div></div>
</x-app-layout>
