<?php

namespace App\Modules\Ipd\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DischargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('ipd.edit') ?? false;
    }

    public function rules(): array
    {
        return [
            'discharge_at' => ['nullable', 'date'],
            'discharge_summary' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'mark_deceased' => ['nullable', 'boolean'],
        ];
    }
}
