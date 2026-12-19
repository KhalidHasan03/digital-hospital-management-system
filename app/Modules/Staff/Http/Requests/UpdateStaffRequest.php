<?php

namespace App\Modules\Staff\Http\Requests;

use App\Models\Staff;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('staff.edit') ?? false;
    }

    public function rules(): array
    {
        $staff = $this->route('staff');
        if (! $staff instanceof Staff) {
            $staff = Staff::query()->find($staff);
        }
        $userId = $staff?->user_id;
        $staffId = $staff?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId), Rule::unique('staff', 'email')->ignore($staffId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'gender' => ['nullable', 'string', 'max:20'],
            'dob' => ['nullable', 'date'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
            'is_doctor' => ['nullable', 'boolean'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'joined_on' => ['nullable', 'date'],
            'password' => ['nullable', 'string', 'min:8'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['string', 'exists:roles,name'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
        ];
    }
}
