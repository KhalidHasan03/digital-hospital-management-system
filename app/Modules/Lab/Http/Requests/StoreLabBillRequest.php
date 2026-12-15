<?php

namespace App\Modules\Lab\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->route('labType', 'pathology');
        $perm = $type === 'radiology' ? 'radiology.add' : 'pathology.add';

        return $this->user()?->can($perm) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))->filter(fn ($i) => filled($i['lab_test_id'] ?? null))->values()->all();
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'case_reference_id' => ['nullable', 'exists:case_references,id'],
            'prescription_id' => ['nullable', 'exists:prescriptions,id'],
            'doctor_id' => ['nullable', 'exists:staff,id'],
            'bill_date' => ['required', 'date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tpa_enabled' => ['nullable', 'boolean'],
            'tpa_organization_id' => ['nullable', 'exists:tpa_organizations,id'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.lab_test_id' => ['required', 'exists:lab_tests,id'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
