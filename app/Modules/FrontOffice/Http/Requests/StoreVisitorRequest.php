<?php

namespace App\Modules\FrontOffice\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreVisitorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('front-office.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'purpose' => ['nullable', 'string', 'max:255'],
            'related_to' => ['nullable', 'string', 'max:255'],
            'patient_id' => ['nullable', 'exists:patients,id'],
            'visited_at' => ['required', 'date'],
            'out_at' => ['nullable', 'date', 'after_or_equal:visited_at'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
