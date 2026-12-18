<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Staff;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Appoint an existing Neekah account by its email. Nobody gets an account made
 * for them here: they sign up to Neekah first, then are given a role.
 */
class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Staff::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', Rule::exists(User::class, 'email')->whereNull('deactivated_at')],
            'role' => ['required', Rule::enum(StaffRole::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.exists' => __('lindung.panel.staff.no_account'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'email' => __('lindung.form.email'),
            'role' => __('lindung.panel.staff.role'),
        ];
    }

    public function account(): User
    {
        return User::where('email', $this->validated('email'))->firstOrFail();
    }

    public function role(): StaffRole
    {
        return StaffRole::from($this->validated('role'));
    }
}
