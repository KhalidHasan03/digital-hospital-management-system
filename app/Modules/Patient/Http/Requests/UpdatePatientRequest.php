<?php

namespace App\Modules\Patient\Http\Requests;

class UpdatePatientRequest extends StorePatientRequest
{
    public function authorize(): bool
    {
        return $this->user('staff')?->can('patients.edit') ?? false;
    }
}
