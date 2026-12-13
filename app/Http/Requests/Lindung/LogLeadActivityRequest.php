<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\LeadActivityType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A call, message, meeting or note, written by hand. The other activity types
 * are only ever recorded by the action that causes them.
 */
class LogLeadActivityRequest extends FormRequest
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
            'activity_type' => ['required', Rule::in(array_column(LeadActivityType::manual(), 'value'))],
            'description' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'activity_type' => __('lindung.panel.work.activity_type'),
            'description' => __('lindung.panel.work.description'),
        ];
    }

    public function type(): LeadActivityType
    {
        return LeadActivityType::from($this->validated('activity_type'));
    }
}
