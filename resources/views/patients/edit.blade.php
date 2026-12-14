<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Patient</h2></x-slot>
    <div class="py-6"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        @if($errors->has('duplicate_patient_id'))
            <div class="mb-4 p-3 bg-yellow-100 text-yellow-900 rounded">Possible duplicate found. Check "Allow duplicate" and save again.</div>
        @endif
        <form method="POST" action="{{ route('patients.update',$patient) }}" class="grid grid-cols-2 gap-4">
            @csrf @method('PUT')
            <label class="col-span-2">Name*<input name="name" value="{{ old('name',$patient->name) }}" class="border rounded w-full p-2" required>@error('name')<div class="text-red-600 text-sm">{{ $message }}</div>@enderror</label>
            <label>Guardian<input name="guardian_name" value="{{ old('guardian_name',$patient->guardian_name) }}" class="border rounded w-full p-2"></label>
            <label>Gender<select name="gender" class="border rounded w-full p-2"><option value="">-</option>@foreach(['male','female','other'] as $g)<option value="{{$g}}" @selected(old('gender',$patient->gender)===$g)>{{$g}}</option>@endforeach</select></label>
            <label>DOB<input type="date" name="dob" value="{{ old('dob', optional($patient->dob)->format('Y-m-d')) }}" class="border rounded w-full p-2"></label>
            <label>Blood Group<input name="blood_group" value="{{ old('blood_group',$patient->blood_group) }}" class="border rounded w-full p-2"></label>
            <label>Phone<input name="phone" value="{{ old('phone',$patient->phone) }}" class="border rounded w-full p-2"></label>
            <label>Alt Phone<input name="alt_phone" value="{{ old('alt_phone',$patient->alt_phone) }}" class="border rounded w-full p-2"></label>
            <label>Email<input name="email" value="{{ old('email',$patient->email) }}" class="border rounded w-full p-2"></label>
            <label>National ID<input name="national_id" value="{{ old('national_id',$patient->national_id) }}" class="border rounded w-full p-2"></label>
            <label class="col-span-2">Address<textarea name="address" class="border rounded w-full p-2">{{ old('address',$patient->address) }}</textarea></label>
            <label>TPA<select name="tpa_organization_id" class="border rounded w-full p-2"><option value="">None</option>@foreach($tpas as $t)<option value="{{$t->id}}" @selected(old('tpa_organization_id',$patient->tpa_organization_id)==$t->id)>{{$t->name}}</option>@endforeach</select></label>
            <label>TPA Member No<input name="tpa_member_no" value="{{ old('tpa_member_no',$patient->tpa_member_no) }}" class="border rounded w-full p-2"></label>
            <label>TPA Validity<input type="date" name="tpa_validity" value="{{ old('tpa_validity', optional($patient->tpa_validity)->format('Y-m-d')) }}" class="border rounded w-full p-2"></label>
            <label class="col-span-2">Allergies<textarea name="allergies" class="border rounded w-full p-2">{{ old('allergies',$patient->allergies) }}</textarea></label>
            <label class="col-span-2">Remarks<textarea name="remarks" class="border rounded w-full p-2">{{ old('remarks',$patient->remarks) }}</textarea></label>
            <label class="col-span-2 flex items-center gap-2 text-sm"><input type="checkbox" name="allow_duplicate" value="1" @checked(old('allow_duplicate'))> Allow duplicate (same name + phone + DOB)</label>
            <div class="col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Update</button></div>
        </form>
    </div></div></div>
</x-app-layout>
