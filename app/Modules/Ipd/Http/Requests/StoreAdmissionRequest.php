<?php

namespace App\Modules\Ipd\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('ipd.add') ?? false;
    }

    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:staff,id'],
            'bed_id' => ['required', 'exists:beds,id'],
            'case_reference_id' => ['nullable', 'exists:case_references,id'],
            'admission_at' => ['nullable', 'date'],
            'admission_type' => ['nullable', 'string', 'max:30'],
            'admission_reason' => ['nullable', 'string'],
            'diagnosis' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'bed_notes' => ['nullable', 'string'],
        ];
    }
}
