<?php

namespace App\Http\Requests\Lindung;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLindungSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageLindungSettings');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'enabled' => ['nullable', 'boolean'],
            'notice_version' => ['required', 'string', 'max:50'],
            'agency_name' => ['nullable', 'string', 'max:200'],
            'agency_registration' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string|bool>
     */
    public function settings(): array
    {
        return [
            'enabled' => $this->boolean('enabled'),
            'notice_version' => trim($this->validated('notice_version')),
            'agency_name' => trim((string) $this->validated('agency_name')),
            'agency_registration' => trim((string) $this->validated('agency_registration')),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'notice_version' => __('lindung.panel.settings.notice_version'),
            'agency_name' => __('lindung.panel.settings.agency_name'),
            'agency_registration' => __('lindung.panel.settings.agency_registration'),
        ];
    }
}
