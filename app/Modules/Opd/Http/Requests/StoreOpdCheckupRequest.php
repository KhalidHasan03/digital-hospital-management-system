<?php

namespace App\Modules\Opd\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOpdCheckupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('opd.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'height_cm' => ['nullable', 'numeric', 'min:0'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'bp' => ['nullable', 'string', 'max:20'],
            'pulse' => ['nullable', 'string', 'max:20'],
            'temperature' => ['nullable', 'numeric'],
            'symptoms' => ['nullable', 'string'],
            'findings' => ['nullable', 'string'],
            'advice' => ['nullable', 'string'],
            'next_visit_date' => ['nullable', 'date'],
        ];
    }
}
