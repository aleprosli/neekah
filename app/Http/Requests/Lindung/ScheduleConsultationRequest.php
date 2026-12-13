<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\ConsultationType;
use App\Support\Lindung\LeadMustBeWorkable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Book a consultation on an open lead that is with a consultant.
 */
class ScheduleConsultationRequest extends FormRequest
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
            'scheduled_at' => ['required', 'date', 'after:now'],
            'consultation_type' => ['required', Rule::enum(ConsultationType::class)],
            'meeting_link' => ['nullable', 'url:https', 'max:255', Rule::requiredIf($this->input('consultation_type') === ConsultationType::Online->value)],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => LeadMustBeWorkable::check($validator, $this->route('lead'), 'scheduled_at')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scheduled_at' => __('lindung.panel.work.scheduled_at'),
            'consultation_type' => __('lindung.panel.work.consultation_type'),
            'meeting_link' => __('lindung.panel.work.meeting_link'),
        ];
    }

    public function type(): ConsultationType
    {
        return ConsultationType::from($this->validated('consultation_type'));
    }
}
