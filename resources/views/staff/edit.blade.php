<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Staff</h2></x-slot>
    <div class="py-6"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        <form method="POST" action="{{ route('staff.update',$staff) }}" class="grid grid-cols-2 gap-4">@csrf @method('PUT')
            <label>Name*<input name="name" value="{{ old('name',$staff->name) }}" class="border rounded w-full p-2" required></label>
            <label>Email*<input name="email" value="{{ old('email',$staff->email) }}" class="border rounded w-full p-2" required>@error('email')<div class="text-red-600 text-sm">{{ $message }}</div>@enderror</label>
            <label>Phone<input name="phone" value="{{ old('phone',$staff->phone) }}" class="border rounded w-full p-2"></label>
            <label>New Password (optional)<input name="password" type="password" class="border rounded w-full p-2"></label>
            <label>Department<select name="department_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($departments as $d)<option value="{{$d->id}}" @selected(old('department_id',$staff->department_id)==$d->id)>{{$d->name}}</option>@endforeach</select></label>
            <label>Designation<select name="designation_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($designations as $d)<option value="{{$d->id}}" @selected(old('designation_id',$staff->designation_id)==$d->id)>{{$d->name}}</option>@endforeach</select></label>
            <label>Specialization<select name="specialization_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($specializations as $s)<option value="{{$s->id}}" @selected(old('specialization_id',$staff->specialization_id)==$s->id)>{{$s->name}}</option>@endforeach</select></label>
            <label>Consultation Fee<input name="consultation_fee" type="number" step="0.01" value="{{ old('consultation_fee',$staff->consultation_fee) }}" class="border rounded w-full p-2"></label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_doctor" value="1" @checked(old('is_doctor',$staff->is_doctor))> Is Doctor</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$staff->is_active))> Active</label>
            <label class="col-span-2">Roles<div class="grid grid-cols-3 gap-2 mt-2">@php $selected = old('roles', $staff->user?->roles?->pluck('name')->all() ?? []); @endphp @foreach($roles as $role)<label class="text-sm"><input type="checkbox" name="roles[]" value="{{$role->name}}" @checked(in_array($role->name,$selected))> {{$role->name}}</label>@endforeach</div></label>
            @if($branches->isNotEmpty())
            <label class="col-span-2">Branch Memberships<div class="grid grid-cols-3 gap-2 mt-2">@foreach($branches as $branch)<label class="text-sm"><input type="checkbox" name="branch_ids[]" value="{{$branch->id}}" @checked(in_array($branch->id, old('branch_ids', $selectedBranchIds ?? [])))> {{$branch->name}} ({{$branch->code}})</label>@endforeach</div></label>
            @endif
            <div class="col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Update</button></div>
        </form>
    </div></div></div>
</x-app-layout>
