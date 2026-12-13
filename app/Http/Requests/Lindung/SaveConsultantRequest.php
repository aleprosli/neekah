<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\AppointmentStatus;
use App\Models\Lindung\Consultant;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Propaganistas\LaravelPhone\Rules\Phone;

/**
 * Appoint a consultant from an existing Neekah account, or update one. The
 * account is named by its sign-in email only when appointing.
 */
class SaveConsultantRequest extends FormRequest
{
    public function authorize(): bool
    {
        $consultant = $this->route('consultant');

        return $consultant
            ? $this->user()->can('update', $consultant)
            : $this->user()->can('create', Consultant::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $consultant = $this->route('consultant');

        return [
            'account_email' => $consultant ? ['prohibited'] : [
                'required', 'email',
                Rule::exists(User::class, 'email')->whereNull('deactivated_at'),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (Consultant::whereHas('user', fn ($user) => $user->where('email', $value))->exists()) {
                        $fail(__('lindung.panel.consultants.already_consultant'));
                    }
                },
            ],
            'consultant_code' => ['required', 'string', 'max:50', Rule::unique(Consultant::class)->ignore($consultant)],
            'full_name' => ['required', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:30', (new Phone)->international()->country('MY')],
            'email' => ['required', 'email', 'max:150'],
            'appointment_status' => $consultant ? ['required', Rule::enum(AppointmentStatus::class)] : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['account_email.exists' => __('lindung.panel.staff.no_account')];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'account_email' => __('lindung.panel.consultants.account_email'),
            'consultant_code' => __('lindung.panel.consultants.code'),
            'full_name' => __('lindung.form.full_name'),
            'phone' => __('lindung.form.phone'),
            'email' => __('lindung.form.email'),
            'appointment_status' => __('lindung.panel.consultants.appointment_status'),
        ];
    }

    public function account(): User
    {
        return User::where('email', $this->validated('account_email'))->firstOrFail();
    }

    protected function prepareForValidation(): void
    {
        if (filled($phone = PhoneNumber::toE164($this->string('phone')->toString()))) {
            $this->merge(['phone' => $phone]);
        }
    }
}
