<?php

namespace App\Modules\Ipd\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferBedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('ipd.edit') ?? false;
    }

    public function rules(): array
    {
        return [
            'bed_id' => ['required', 'exists:beds,id'],
            'transfer_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
