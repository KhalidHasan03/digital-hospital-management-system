<x-app-layout>
    <x-slot name="header">
        <div class="min-w-0">
            <p class="ui-kicker">Core Operations</p>
            <h1 class="mt-1 text-xl font-semibold tracking-tight text-ink-900 sm:text-2xl">Edit Patient</h1>
            <p class="mt-1 text-sm text-ink-500">Update the demographic record for {{ $patient->name }}.</p>
        </div>
    </x-slot>

    <div class="mx-auto max-w-4xl">
        <section class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="text-base font-semibold text-ink-900">Patient details</h2>
                    <p class="mt-1 text-sm text-ink-500">Fields marked with * are required.</p>
                </div>
            </div>
            <div class="ui-card-body">
                @if($errors->has('duplicate_patient_id'))
                    <x-ui.banner tone="warning" class="mb-5">Possible duplicate found. Check "Allow duplicate" and save again.</x-ui.banner>
                @endif

                <form method="POST" action="{{ route('patients.update',$patient) }}" class="grid grid-cols-1 gap-x-5 gap-y-4 md:grid-cols-2">
                    @csrf @method('PUT')
                    <label class="ui-label md:col-span-2">Name*
                        <input name="name" value="{{ old('name',$patient->name) }}" class="ui-input mt-1.5 h-11 text-sm" required>
                        @error('name')<div class="mt-1.5 text-sm text-danger">{{ $message }}</div>@enderror
                    </label>
                    <label class="ui-label">Guardian
                        <input name="guardian_name" value="{{ old('guardian_name',$patient->guardian_name) }}" class="ui-input mt-1.5 h-11 text-sm">
                    </label>
                    <label class="ui-label">Gender
                        <select name="gender" class="ui-input mt-1.5 h-11 text-sm"><option value="">-</option>@foreach(['male','female','other'] as $g)<option value="{{$g}}" @selected(old('gender',$patient->gender)===$g)>{{$g}}</option>@endforeach</select>
                    </label>
                    <label class="ui-label">DOB
                        <input type="date" name="dob" value="{{ old('dob', optional($patient->dob)->format('Y-m-d')) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                    </label>
                    <label class="ui-label">Blood Group
                        <input name="blood_group" value="{{ old('blood_group',$patient->blood_group) }}" class="ui-input mt-1.5 h-11 text-sm">
                    </label>
                    <label class="ui-label">Phone
                        <input name="phone" value="{{ old('phone',$patient->phone) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                    </label>
                    <label class="ui-label">Alt Phone
                        <input name="alt_phone" value="{{ old('alt_phone',$patient->alt_phone) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                    </label>
                    <label class="ui-label">Email
                        <input name="email" value="{{ old('email',$patient->email) }}" class="ui-input mt-1.5 h-11 text-sm">
                    </label>
                    <label class="ui-label">National ID
                        <input name="national_id" value="{{ old('national_id',$patient->national_id) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                    </label>
                    <label class="ui-label md:col-span-2">Address
                        <textarea name="address" class="ui-input mt-1.5 text-sm">{{ old('address',$patient->address) }}</textarea>
                    </label>
                    <label class="ui-label">TPA
                        <select name="tpa_organization_id" class="ui-input mt-1.5 h-11 text-sm"><option value="">None</option>@foreach($tpas as $t)<option value="{{$t->id}}" @selected(old('tpa_organization_id',$patient->tpa_organization_id)==$t->id)>{{$t->name}}</option>@endforeach</select>
                    </label>
                    <label class="ui-label">TPA Member No
                        <input name="tpa_member_no" value="{{ old('tpa_member_no',$patient->tpa_member_no) }}" class="ui-input mt-1.5 h-11 text-sm">
                    </label>
                    <label class="ui-label">TPA Validity
                        <input type="date" name="tpa_validity" value="{{ old('tpa_validity', optional($patient->tpa_validity)->format('Y-m-d')) }}" class="ui-input mt-1.5 h-11 text-sm tabular-nums">
                    </label>
                    <label class="ui-label md:col-span-2">Allergies
                        <textarea name="allergies" class="ui-input mt-1.5 text-sm">{{ old('allergies',$patient->allergies) }}</textarea>
                    </label>
                    <label class="ui-label md:col-span-2">Remarks
                        <textarea name="remarks" class="ui-input mt-1.5 text-sm">{{ old('remarks',$patient->remarks) }}</textarea>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-ink-700 md:col-span-2">
                        <input type="checkbox" name="allow_duplicate" value="1" class="h-4 w-4 rounded border-ink-300 text-brand-700 focus:ring-brand-500/25" @checked(old('allow_duplicate'))>
                        Allow duplicate (same name + phone + DOB)
                    </label>
                    <div class="md:col-span-2"><button class="ui-btn-primary">Update</button></div>
                </form>
            </div>
        </section>
    </div>
</x-app-layout>
