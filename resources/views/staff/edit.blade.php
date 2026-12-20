<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="ui-kicker">Human Resources</p>
            <h2 class="mt-1 text-xl font-semibold tracking-tight text-ink-900">Edit Staff</h2>
        </div>
    </x-slot>
    <div class="max-w-5xl">
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <p class="ui-kicker">Staff Profile</p>
                    <p class="mt-1 text-sm text-ink-500">Update staff details, roles, and branch memberships.</p>
                </div>
                <a href="{{ route('staff.index') }}" class="ui-btn-secondary">Back</a>
            </div>
            <div class="ui-card-body">
                <form method="POST" action="{{ route('staff.update',$staff) }}" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @csrf @method('PUT')
                    <label class="block">
                        <span class="ui-label">Name <span class="text-danger">*</span></span>
                        <input name="name" value="{{ old('name',$staff->name) }}" class="ui-input mt-1" required>
                    </label>
                    <label class="block">
                        <span class="ui-label">Email <span class="text-danger">*</span></span>
                        <input name="email" value="{{ old('email',$staff->email) }}" class="ui-input mt-1" required>
                        @error('email')<div class="mt-1 text-xs text-danger">{{ $message }}</div>@enderror
                    </label>
                    <label class="block">
                        <span class="ui-label">Phone</span>
                        <input name="phone" value="{{ old('phone',$staff->phone) }}" class="ui-input mt-1">
                    </label>
                    <label class="block">
                        <span class="ui-label">New Password (optional)</span>
                        <input name="password" type="password" class="ui-input mt-1">
                    </label>
                    <label class="block">
                        <span class="ui-label">Department</span>
                        <select name="department_id" class="ui-input mt-1">
                            <option value="">-</option>
                            @foreach($departments as $d)<option value="{{$d->id}}" @selected(old('department_id',$staff->department_id)==$d->id)>{{$d->name}}</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="ui-label">Designation</span>
                        <select name="designation_id" class="ui-input mt-1">
                            <option value="">-</option>
                            @foreach($designations as $d)<option value="{{$d->id}}" @selected(old('designation_id',$staff->designation_id)==$d->id)>{{$d->name}}</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="ui-label">Specialization</span>
                        <select name="specialization_id" class="ui-input mt-1">
                            <option value="">-</option>
                            @foreach($specializations as $s)<option value="{{$s->id}}" @selected(old('specialization_id',$staff->specialization_id)==$s->id)>{{$s->name}}</option>@endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="ui-label">Consultation Fee</span>
                        <input name="consultation_fee" type="number" step="0.01" value="{{ old('consultation_fee',$staff->consultation_fee) }}" class="ui-input mt-1 tabular-nums">
                    </label>
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input type="checkbox" name="is_doctor" value="1" @checked(old('is_doctor',$staff->is_doctor)) class="rounded border-ink-300 text-brand-600 focus:ring-brand-500/25">
                        <span>Is Doctor</span>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-ink-700">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active',$staff->is_active)) class="rounded border-ink-300 text-brand-600 focus:ring-brand-500/25">
                        <span>Active</span>
                    </label>
                    <div class="md:col-span-2">
                        <span class="ui-label">Roles</span>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @php $selected = old('roles', $staff->user?->roles?->pluck('name')->all() ?? []); @endphp
                            @foreach($roles as $role)
                                <label class="flex items-center gap-2 rounded-lg border border-ink-200 px-3 py-2 text-sm text-ink-700">
                                    <input type="checkbox" name="roles[]" value="{{$role->name}}" @checked(in_array($role->name,$selected)) class="rounded border-ink-300 text-brand-600 focus:ring-brand-500/25">
                                    <span>{{ $role->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @if($branches->isNotEmpty())
                    <div class="md:col-span-2">
                        <span class="ui-label">Branch Memberships</span>
                        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach($branches as $branch)
                                <label class="flex items-center gap-2 rounded-lg border border-ink-200 px-3 py-2 text-sm text-ink-700">
                                    <input type="checkbox" name="branch_ids[]" value="{{$branch->id}}" @checked(in_array($branch->id, old('branch_ids', $selectedBranchIds ?? []))) class="rounded border-ink-300 text-brand-600 focus:ring-brand-500/25">
                                    <span>{{ $branch->name }} <span class="text-ink-400">({{ $branch->code }})</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    <div class="md:col-span-2 flex items-center justify-end gap-3 border-t border-ink-100 pt-4">
                        <a href="{{ route('staff.index') }}" class="ui-btn-secondary">Cancel</a>
                        <button class="ui-btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
