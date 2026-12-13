<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\ApplicationStatus;
use App\Models\Lindung\Lead;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Move an application. A consultant records the agency's own progress; a
 * status the operator decides is recorded only by an admin or manager, who
 * confirms they checked it with the operator and says how.
 */
class ChangeApplicationStatusRequest extends FormRequest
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
        $confirmed = $this->targetsOperatorStatus();

        return [
            'status' => ['required', Rule::in(array_column(ApplicationStatus::settableBy($this->user()->can('assign', Lead::class)), 'value'))],
            'operator_reference' => ['nullable', 'string', 'max:150', Rule::requiredIf($confirmed && blank($this->route('application')->operator_reference))],
            'confirmed_with_operator' => $confirmed ? ['accepted'] : ['nullable'],
            'note' => [$confirmed ? 'required' : 'nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $application = $this->route('application');

            if ($application->status->isFinal()) {
                $validator->errors()->add('status', __('lindung.panel.applications.final'));
            } elseif ($application->status->value === $this->input('status')) {
                $validator->errors()->add('status', __('lindung.panel.applications.same_status'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['confirmed_with_operator.accepted' => __('lindung.panel.applications.confirm_required')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => __('lindung.panel.leads.status'),
            'operator_reference' => __('lindung.panel.applications.operator_reference'),
            'note' => __('lindung.panel.applications.note'),
        ];
    }

    public function status(): ApplicationStatus
    {
        return ApplicationStatus::from($this->validated('status'));
    }

    private function targetsOperatorStatus(): bool
    {
        return ApplicationStatus::tryFrom((string) $this->input('status'))?->needsOperatorConfirmation() ?? false;
    }
}
