<?php

namespace App\Modules\Opd\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('opd.add') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => filled($i['medicine_name'] ?? null))
            ->values()->all();
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'prescription_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.medicine_id' => ['nullable', 'integer'],
            'items.*.medicine_name' => ['required', 'string', 'max:255'],
            'items.*.dose' => ['nullable', 'string', 'max:100'],
            'items.*.frequency' => ['nullable', 'string', 'max:100'],
            'items.*.duration' => ['nullable', 'string', 'max:100'],
            'items.*.instruction' => ['nullable', 'string', 'max:255'],
        ];
    }
}
