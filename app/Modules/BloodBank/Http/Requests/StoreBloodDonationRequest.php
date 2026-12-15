<?php

namespace App\Modules\BloodBank\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBloodDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('blood-bank.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'blood_donor_id' => ['required', 'exists:blood_donors,id'],
            'blood_component_id' => ['required', 'exists:blood_components,id'],
            'donated_at' => ['required', 'date'],
            'bag_no' => ['required', 'string', 'max:50', 'unique:blood_bags,bag_no'],
            'expiry_date' => ['required', 'date', 'after_or_equal:donated_at'],
            'quantity_ml' => ['nullable', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
