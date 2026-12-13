<?php

namespace App\Http\Requests\Lindung;

use App\Models\Lindung\Consultant;
use App\Models\Lindung\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Give the lead to a consultant. Whether that consultant may take leads
 * (active, registration verified and in force) is checked by AssignLead.
 */
class AssignLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('assign', Lead::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'consultant_id' => ['required', 'integer', Rule::exists(Consultant::class, 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['consultant_id' => __('lindung.panel.work.consultant')];
    }

    public function consultant(): Consultant
    {
        return Consultant::findOrFail($this->validated('consultant_id'));
    }
}
