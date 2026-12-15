<?php

namespace App\Modules\BloodBank\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreBloodIssueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('blood-bank.add') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))->filter(fn ($i) => filled($i['blood_bag_id'] ?? null))->values()->all();
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'case_reference_id' => ['nullable', 'exists:case_references,id'],
            'doctor_id' => ['nullable', 'exists:staff,id'],
            'issue_date' => ['required', 'date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'default_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.blood_bag_id' => ['required', 'exists:blood_bags,id', 'distinct'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
