<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\ConsultationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Mark a booked consultation as held or called off.
 */
class CloseConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('work', $this->route('lead'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'outcome' => ['required', Rule::in([ConsultationStatus::Completed->value, ConsultationStatus::Cancelled->value])],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->route('consultation')->status !== ConsultationStatus::Scheduled) {
                $validator->errors()->add('outcome', __('lindung.panel.work.consultation_closed'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'outcome' => __('lindung.panel.work.outcome'),
            'notes' => __('lindung.panel.work.notes'),
        ];
    }

    public function completed(): bool
    {
        return $this->validated('outcome') === ConsultationStatus::Completed->value;
    }
}
