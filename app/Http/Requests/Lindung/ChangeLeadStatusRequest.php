<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\LeadStatus;
use App\Models\Lindung\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A manager may set most statuses; a consultant may only mark the customer
 * contacted or not proceeding. The application statuses are not set by hand
 * until application tracking exists to verify them.
 */
class ChangeLeadStatusRequest extends FormRequest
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
            'status' => ['required', Rule::in(array_column(self::choicesFor($this->user()->can('assign', Lead::class)), 'value'))],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return list<LeadStatus>
     */
    public static function choicesFor(bool $isManager): array
    {
        return $isManager ? LeadStatus::settableByManager() : LeadStatus::settableByConsultant();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('lindung.panel.leads.status'),
            'note' => __('lindung.panel.work.description'),
        ];
    }

    public function status(): LeadStatus
    {
        return LeadStatus::from($this->validated('status'));
    }
}
