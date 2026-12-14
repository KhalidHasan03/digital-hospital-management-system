<?php

namespace App\Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAppointmentStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('appointments.edit') ?? false;
    }

    public function rules(): array
    {
        return ['status' => ['required', Rule::in(['scheduled', 'checked_in', 'completed', 'cancelled', 'no_show'])]];
    }
}
