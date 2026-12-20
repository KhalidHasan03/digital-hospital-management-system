@props([
    'patients' => collect(),
    'doctors' => collect(),
    'action',
    'method' => 'POST',
    'submitLabel' => 'Create Appointment',
    'cancelHref' => null,
    'showHeader' => true,
])

@php
    $formMethod = strtoupper($method);
@endphp

@if($errors->any())
    <div class="mb-5 rounded-xl border border-danger-ring bg-danger-soft px-4 py-3 text-sm text-danger">
        <p class="font-semibold">Please correct the highlighted fields.</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if(!in_array($formMethod, ['GET', 'POST']))
        @method($formMethod)
    @endif

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <div class="md:col-span-2">
            <label for="appointment_patient_id" class="ui-label">Patient <span class="text-danger">*</span></label>
            <div class="relative mt-1.5">
                <select id="appointment_patient_id" name="patient_id" class="ui-input ui-select-custom h-11 pr-10" required>
                    <option value="">Select patient</option>
                    @foreach($patients as $p)
                        <option value="{{ $p->id }}" @selected((string) old('patient_id') === (string) $p->id)>{{ $p->patient_no }} - {{ $p->name }}</option>
                    @endforeach
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-400"><x-icons.chevron-down class="h-4 w-4" /></span>
            </div>
            <x-input-error :messages="$errors->get('patient_id')" class="mt-2" />
        </div>

        <div>
            <label for="appointment_doctor_id" class="ui-label">Doctor <span class="text-danger">*</span></label>
            <div class="relative mt-1.5">
                <select id="appointment_doctor_id" name="doctor_id" class="ui-input ui-select-custom h-11 pr-10" required>
                    <option value="">Select doctor</option>
                    @foreach($doctors as $d)
                        <option value="{{ $d->id }}" @selected((string) old('doctor_id') === (string) $d->id)>
                            {{ $d->name }} @if(!is_null($d->consultation_fee)) ({{ number_format((float) $d->consultation_fee, 2) }}) @endif
                        </option>
                    @endforeach
                </select>
                <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-ink-400"><x-icons.chevron-down class="h-4 w-4" /></span>
            </div>
            <x-input-error :messages="$errors->get('doctor_id')" class="mt-2" />
        </div>

        <div>
            <label for="appointment_date" class="ui-label">Appointment Date <span class="text-danger">*</span></label>
            <input id="appointment_date" type="date" name="appointment_date" value="{{ old('appointment_date', now()->toDateString()) }}" class="ui-input mt-1.5 h-11" required>
            <x-input-error :messages="$errors->get('appointment_date')" class="mt-2" />
        </div>

        <div>
            <label for="appointment_start_time" class="ui-label">Start Time</label>
            <input id="appointment_start_time" type="time" name="start_time" value="{{ old('start_time') }}" class="ui-input mt-1.5 h-11">
            <x-input-error :messages="$errors->get('start_time')" class="mt-2" />
        </div>

        <div>
            <label for="appointment_end_time" class="ui-label">End Time</label>
            <input id="appointment_end_time" type="time" name="end_time" value="{{ old('end_time') }}" class="ui-input mt-1.5 h-11">
            <x-input-error :messages="$errors->get('end_time')" class="mt-2" />
        </div>

        <div>
            <label for="appointment_fee" class="ui-label">Fee</label>
            <input id="appointment_fee" type="number" step="0.01" min="0" name="fee" value="{{ old('fee', 0) }}" class="ui-input mt-1.5 h-11 tabular-nums">
            <p class="mt-1.5 text-xs text-ink-500">If fee is greater than 0, an invoice is created automatically (1:1).</p>
            <x-input-error :messages="$errors->get('fee')" class="mt-2" />
        </div>

        <div>
            <label for="appointment_source" class="ui-label">Source</label>
            <input id="appointment_source" name="source" value="{{ old('source', 'front_office') }}" class="ui-input mt-1.5 h-11" placeholder="front_office">
            <x-input-error :messages="$errors->get('source')" class="mt-2" />
        </div>

        <div class="md:col-span-2">
            <label for="appointment_reason" class="ui-label">Reason</label>
            <textarea id="appointment_reason" name="reason" rows="3" class="ui-input mt-1.5">{{ old('reason') }}</textarea>
            <x-input-error :messages="$errors->get('reason')" class="mt-2" />
        </div>

        <div class="md:col-span-2">
            <label for="appointment_notes" class="ui-label">Notes</label>
            <textarea id="appointment_notes" name="notes" rows="3" class="ui-input mt-1.5">{{ old('notes') }}</textarea>
            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-end gap-3 border-t border-ink-200 pt-4">
        @if($cancelHref)
            <a href="{{ $cancelHref }}" class="ui-btn-secondary">{{ __('Cancel') }}</a>
        @endif
        <button type="submit" class="ui-btn-primary">{{ $submitLabel }}</button>
    </div>
</form>
