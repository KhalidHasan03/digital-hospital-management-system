<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Front Office / Visitors</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Log Visitor</h1>
            <p class="mt-1 text-sm text-ink-500">Record arrival details and, when known, the departure time.</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="ui-card">
                <div class="ui-card-header">
                    <div>
                        <h2 class="text-base font-semibold text-ink-900">Visitor details</h2>
                        <p class="mt-1 text-sm text-ink-500">Fields marked with an asterisk are required.</p>
                    </div>
                </div>
                <div class="ui-card-body">
                    @if($errors->any())
                        <x-ui.banner tone="danger" class="mb-4">
                            <ul class="list-disc space-y-1 pl-5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </x-ui.banner>
                    @endif
                    <form method="POST" action="{{ route('front-office.visitors.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2">@csrf
                        <label class="ui-label sm:col-span-2">Name <span class="text-danger">*</span>
                            <input name="name" value="{{ old('name') }}" class="ui-input mt-1.5 h-11" required>
                        </label>
                        <label class="ui-label">Phone
                            <input name="phone" value="{{ old('phone') }}" class="ui-input mt-1.5 h-11 tabular-nums">
                        </label>
                        <label class="ui-label">Purpose
                            <input name="purpose" value="{{ old('purpose') }}" class="ui-input mt-1.5 h-11">
                        </label>
                        <label class="ui-label sm:col-span-2">Related To
                            <input name="related_to" value="{{ old('related_to') }}" class="ui-input mt-1.5 h-11">
                        </label>
                        <label class="ui-label sm:col-span-2">Patient (optional)
                            <select name="patient_id" class="ui-input ui-select-custom mt-1.5 h-11 pr-10">
                                <option value="">-</option>
                                @foreach($patients as $p)<option value="{{ $p->id }}" @selected(old('patient_id')==$p->id)>{{ $p->patient_no }} - {{ $p->name }}</option>@endforeach
                            </select>
                        </label>
                        <label class="ui-label">Visited At <span class="text-danger">*</span>
                            <input type="datetime-local" name="visited_at" value="{{ old('visited_at', now()->format('Y-m-d\TH:i')) }}" class="ui-input mt-1.5 h-11" required>
                        </label>
                        <label class="ui-label">Out At
                            <input type="datetime-local" name="out_at" value="{{ old('out_at') }}" class="ui-input mt-1.5 h-11">
                        </label>
                        <label class="ui-label sm:col-span-2">Notes
                            <textarea name="notes" rows="3" class="ui-input mt-1.5">{{ old('notes') }}</textarea>
                        </label>
                        <div class="flex items-center justify-end border-t border-ink-200 pt-4 sm:col-span-2">
                            <button type="submit" class="ui-btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
