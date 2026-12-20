<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="ui-kicker">Master Data</p>
                <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Doctor Schedules</h2>
            </div>
            <a href="{{ route('masters.index') }}" class="ui-btn-secondary">Back</a>
        </div>
    </x-slot>
    <div class="space-y-4">
        @if(session('status'))<x-ui.banner variant="success">{{ session('status') }}</x-ui.banner>@endif
        @if($errors->any())
            <x-ui.banner variant="danger" title="Please fix the following:">
                <ul class="list-disc pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
            </x-ui.banner>
        @endif

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">New Schedule</p>
                    <p class="mt-1 text-sm text-ink-500">Define doctor availability by weekday and shift.</p>
                </div>
            </div>
            <div class="ui-card-body">
                <form method="POST" action="{{ route('masters.doctor-schedules.store') }}" class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-6">
                    @csrf
                    <label class="block xl:col-span-2">
                        <span class="ui-label">Doctor <span class="text-danger">*</span></span>
                        <select name="doctor_id" class="ui-input mt-1" required>
                            <option value="">Select doctor</option>
                            @foreach($doctors as $d)<option value="{{$d->id}}">{{$d->name}}</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="ui-label">Weekday</span>
                        <select name="weekday" class="ui-input mt-1">
                            @foreach(['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $i=>$day)<option value="{{$i}}">{{$day}}</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="ui-label">Shift <span class="text-danger">*</span></span>
                        <select name="shift_id" class="ui-input mt-1" required>
                            <option value="">Select shift</option>
                            @foreach($shifts as $s)<option value="{{$s->id}}">{{$s->name}} ({{$s->start_time}}-{{$s->end_time}})</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="ui-label">Slot (min) <span class="text-danger">*</span></span>
                        <input name="slot_minutes" type="number" min="5" max="120" value="15" class="ui-input mt-1" required>
                    </label>
                    <label class="block">
                        <span class="ui-label">Max Patients <span class="text-danger">*</span></span>
                        <input name="max_patients" type="number" min="1" value="20" class="ui-input mt-1" required>
                    </label>
                    <label class="flex items-center gap-2 self-end pb-2 text-sm text-ink-700">
                        <input type="checkbox" name="is_active" value="1" checked class="rounded border-ink-300 text-brand-600 focus:ring-brand-500/25">
                        <span>Active</span>
                    </label>
                    <div class="md:col-span-2 xl:col-span-6 flex justify-end">
                        <button class="ui-btn-primary">Save Schedule</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Schedules</p>
                    <p class="mt-1 text-sm text-ink-500">Configured doctor slots by weekday.</p>
                </div>
                <span class="ui-pill ui-pill-neutral tabular-nums">{{ $schedules->total() }} total</span>
            </div>
            <div class="ui-table-wrap">
                <table class="ui-table">
                    <thead>
                        <tr>
                            <th class="ui-th">Doctor</th>
                            <th class="ui-th">Weekday</th>
                            <th class="ui-th">Shift</th>
                            <th class="ui-th text-right">Slot (min)</th>
                            <th class="ui-th text-right">Max</th>
                            <th class="ui-th">Status</th>
                            <th class="ui-th text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($schedules as $s)
                        <tr>
                            <td class="ui-td font-medium text-ink-900">{{ $s->doctor?->name ?? '—' }}</td>
                            <td class="ui-td">{{ ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$s->weekday] ?? $s->weekday }}</td>
                            <td class="ui-td">{{ $s->shift?->name ?? '—' }}</td>
                            <td class="ui-td-num tabular-nums">{{ $s->slot_minutes }}</td>
                            <td class="ui-td-num tabular-nums">{{ $s->max_patients }}</td>
                            <td class="ui-td">
                                @if($s->is_active)
                                    <x-ui.status-pill status="active">Active</x-ui.status-pill>
                                @else
                                    <x-ui.status-pill status="inactive">Inactive</x-ui.status-pill>
                                @endif
                            </td>
                            <td class="ui-td text-right">
                                <form method="POST" action="{{ route('masters.doctor-schedules.destroy',$s) }}" class="inline">
                                    @csrf @method('DELETE')
                                    <button class="ui-btn-danger !px-3 !py-1.5 !text-xs" onclick="return confirm('Delete?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10">
                                <x-ui.empty-state title="No schedules configured" description="Add a doctor schedule to control appointment slot availability." />
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-ink-200 px-5 py-4">{{ $schedules->links() }}</div>
        </div>
    </div>
</x-app-layout>
