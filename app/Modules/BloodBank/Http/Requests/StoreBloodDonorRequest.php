<?php

namespace App\Modules\BloodBank\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBloodDonorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('blood-bank.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'blood_group_id' => ['required', 'exists:blood_groups,id'],
            'gender' => ['nullable', 'string', 'max:20'],
            'dob' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
