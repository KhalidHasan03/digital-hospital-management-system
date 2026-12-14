<?php

namespace App\Modules\Opd\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOpdVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('opd.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:staff,id'],
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'case_reference_id' => ['nullable', 'exists:case_references,id'],
            'visit_at' => ['nullable', 'date'],
            'visit_type' => ['nullable', 'string', 'max:30'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0'],
            'symptoms' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
