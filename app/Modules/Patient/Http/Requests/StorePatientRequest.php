<?php

namespace App\Modules\Patient\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('patients.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
            'dob' => ['nullable', 'date'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'marital_status' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'national_id' => ['nullable', 'string', 'max:50'],
            'allergies' => ['nullable', 'string'],
            'remarks' => ['nullable', 'string'],
            'tpa_organization_id' => ['nullable', 'exists:tpa_organizations,id'],
            'tpa_member_no' => ['nullable', 'string', 'max:100'],
            'tpa_validity' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'allow_duplicate' => ['nullable', 'boolean'],
        ];
    }
}
