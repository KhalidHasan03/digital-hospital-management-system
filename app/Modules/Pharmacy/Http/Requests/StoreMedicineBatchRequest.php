<?php

namespace App\Modules\Pharmacy\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMedicineBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('pharmacy.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'batch_no' => ['required', 'string', 'max:100'],
            'expiry_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
