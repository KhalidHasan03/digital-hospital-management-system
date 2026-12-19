<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Add Staff</h2></x-slot>
    <div class="py-6"><div class="max-w-4xl mx-auto sm:px-6 lg:px-8"><div class="bg-white p-6 shadow-sm rounded">
        <form method="POST" action="{{ route('staff.store') }}" class="grid grid-cols-2 gap-4">@csrf
            <label>Name*<input name="name" value="{{ old('name') }}" class="border rounded w-full p-2" required>@error('name')<div class="text-red-600 text-sm">{{ $message }}</div>@enderror</label>
            <label>Email*<input name="email" value="{{ old('email') }}" class="border rounded w-full p-2" required>@error('email')<div class="text-red-600 text-sm">{{ $message }}</div>@enderror</label>
            <label>Phone<input name="phone" value="{{ old('phone') }}" class="border rounded w-full p-2"></label>
            <label>Password<input name="password" type="password" class="border rounded w-full p-2" placeholder="default: password"></label>
            <label>Department<select name="department_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($departments as $d)<option value="{{$d->id}}" @selected(old('department_id')==$d->id)>{{$d->name}}</option>@endforeach</select></label>
            <label>Designation<select name="designation_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($designations as $d)<option value="{{$d->id}}" @selected(old('designation_id')==$d->id)>{{$d->name}}</option>@endforeach</select></label>
            <label>Specialization<select name="specialization_id" class="border rounded w-full p-2"><option value="">-</option>@foreach($specializations as $s)<option value="{{$s->id}}" @selected(old('specialization_id')==$s->id)>{{$s->name}}</option>@endforeach</select></label>
            <label>Consultation Fee<input name="consultation_fee" type="number" step="0.01" value="{{ old('consultation_fee',0) }}" class="border rounded w-full p-2"></label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_doctor" value="1" @checked(old('is_doctor'))> Is Doctor</label>
            <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))> Active</label>
            <label class="col-span-2">Roles<div class="grid grid-cols-3 gap-2 mt-2">@foreach($roles as $role)<label class="text-sm"><input type="checkbox" name="roles[]" value="{{$role->name}}" @checked(in_array($role->name, old('roles',[])))> {{$role->name}}</label>@endforeach</div></label>
            @if($branches->isNotEmpty())
            <label class="col-span-2">Branch Memberships<div class="grid grid-cols-3 gap-2 mt-2">@foreach($branches as $branch)<label class="text-sm"><input type="checkbox" name="branch_ids[]" value="{{$branch->id}}" @checked(in_array($branch->id, old('branch_ids', $selectedBranchIds ?? [])))> {{$branch->name}} ({{$branch->code}})</label>@endforeach</div></label>
            @endif
            <div class="col-span-2"><button class="px-4 py-2 bg-indigo-600 text-white rounded">Save</button></div>
        </form>
    </div></div></div>
</x-app-layout>
