<?php

namespace App\Modules\Pharmacy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePharmacySaleReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pharmacy.edit') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $items = collect($this->input('items', []))
            ->filter(fn ($i) => filled($i['pharmacy_sale_item_id'] ?? null) && (float) ($i['quantity'] ?? 0) > 0)
            ->values()->all();
        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'return_date' => ['required', 'date'],
            'reason' => ['nullable', 'string'],
            'refund_method' => ['nullable', 'string', 'max:30'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pharmacy_sale_item_id' => ['required', 'exists:pharmacy_sale_items,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ];
    }
}
