<?php

namespace App\Modules\Lab\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLabResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->route('labType', 'pathology');
        $perm = $type === 'radiology' ? 'radiology.edit' : 'pathology.edit';

        return $this->user()?->can($perm) ?? false;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array'],
            'items.*.report_status' => ['required', 'in:pending,collected,reported'],
            'items.*.result_notes' => ['nullable', 'string'],
            'items.*.results' => ['nullable', 'array'],
            'items.*.results.*.result_value' => ['nullable', 'string', 'max:255'],
            'items.*.results.*.remark' => ['nullable', 'string', 'max:255'],
        ];
    }
}
