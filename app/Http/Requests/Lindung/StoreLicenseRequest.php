<?php

namespace App\Http\Requests\Lindung;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A registration as the consultant shows it. It is recorded as pending until
 * an admin checks it against the operator's record.
 */
class StoreLicenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('consultant'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'operator_name' => ['required', 'string', 'max:200'],
            'registration_number' => ['required', 'string', 'max:100'],
            'qualification_type' => ['required', 'string', 'max:100'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after:valid_from'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'operator_name' => __('lindung.panel.consultants.operator'),
            'registration_number' => __('lindung.panel.consultants.registration'),
            'qualification_type' => __('lindung.panel.consultants.qualification'),
            'valid_from' => __('lindung.panel.consultants.valid_from'),
            'valid_until' => __('lindung.panel.consultants.valid_until'),
        ];
    }
}
