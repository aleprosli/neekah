<?php

namespace App\Http\Requests\Lindung;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The consultant says why the lead should go to someone else, so the manager
 * can choose well.
 */
class RequestReassignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('respond', $this->route('lead'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => __('lindung.panel.work.reason')];
    }
}
