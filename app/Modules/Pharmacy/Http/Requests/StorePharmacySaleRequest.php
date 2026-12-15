<?php

namespace App\Modules\Pharmacy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePharmacySaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pharmacy.add') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => filled($i['medicine_batch_id'] ?? null) || filled($i['quantity'] ?? null) || filled($i['unit_price'] ?? null))
            ->values()
            ->all();
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['nullable', 'exists:staff,id'],
            'case_reference_id' => ['nullable', 'exists:case_references,id'],
            'prescription_id' => ['nullable', 'exists:prescriptions,id'],
            'sale_date' => ['required', 'date'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_batch_id' => ['required', 'exists:medicine_batches,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
