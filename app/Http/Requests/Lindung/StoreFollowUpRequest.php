<?php

namespace App\Http\Requests\Lindung;

use App\Support\Lindung\LeadMustBeWorkable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * A reminder on an open lead that is with a consultant.
 */
class StoreFollowUpRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:200'],
            'due_at' => ['required', 'date', 'after:now'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => LeadMustBeWorkable::check($validator, $this->route('lead'), 'title')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('lindung.panel.work.followup_title'),
            'due_at' => __('lindung.panel.work.due_at'),
            'description' => __('lindung.panel.work.description'),
        ];
    }
}
