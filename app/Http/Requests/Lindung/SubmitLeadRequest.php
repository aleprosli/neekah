<?php

namespace App\Http\Requests\Lindung;

use App\Enums\Lindung\BudgetRange;
use App\Enums\Lindung\ConsentType;
use App\Enums\Lindung\ContactTime;
use App\Enums\Lindung\MaritalStatus;
use App\Enums\Lindung\MonthlyIncome;
use App\Enums\Lindung\SmokerStatus;
use App\Models\Lindung\Category;
use App\Rules\Turnstile;
use App\Support\PhoneNumber;
use App\Support\States;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Propaganistas\LaravelPhone\Rules\Phone;

/**
 * The public consultation form. It asks only what a consultant needs to make
 * contact: no date of birth, no IC number and no medical history.
 */
class SubmitLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', 'string', Rule::exists(Category::class, 'slug')->where('is_active', true)],
            'full_name' => ['required', 'string', 'min:2', 'max:200'],
            'phone' => ['required', 'string', 'max:30', (new Phone)->international()->country('MY')],
            'email' => ['nullable', 'email', 'max:150'],
            'smoker_status' => ['required', Rule::enum(SmokerStatus::class)],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today()->subYears(self::MIN_AGE)->toDateString(), 'after:'.today()->subYears(self::MAX_AGE + 1)->toDateString()],
            'state' => ['required', 'string', Rule::in(States::names())],
            'monthly_income' => ['required', Rule::enum(MonthlyIncome::class)],
            'marital_status' => ['nullable', Rule::enum(MaritalStatus::class)],
            'budget_range' => ['nullable', Rule::enum(BudgetRange::class)],
            'preferred_contact_time' => ['required', Rule::enum(ContactTime::class)],
            'message' => ['nullable', 'string', 'max:1000'],
            ConsentType::PrivacyNotice->field() => ['accepted'],
            ConsentType::ConsultationContact->field() => ['accepted'],
            ConsentType::Marketing->field() => ['nullable', 'boolean'],
            'cf-turnstile-response' => [app(Turnstile::class)],
        ];
    }

    /** The youngest who can ask for themselves, and the oldest a plan is usually open to. */
    public const MIN_AGE = 18;

    public const MAX_AGE = 70;

    public function category(): Category
    {
        return Category::where('slug', $this->validated('category'))->firstOrFail();
    }

    /**
     * @return array{full_name: string, phone: string, email: string|null, date_of_birth: string, smoker_status: string, state: string, monthly_income: string, marital_status: string|null, budget_range: string|null, preferred_contact_time: string, message: string|null, consents: array<string, bool>}
     */
    public function lead(): array
    {
        return [
            'full_name' => trim($this->validated('full_name')),
            'phone' => $this->validated('phone'),
            'email' => $this->validated('email') ?: null,
            'date_of_birth' => $this->validated('date_of_birth'),
            'smoker_status' => $this->validated('smoker_status'),
            'state' => $this->validated('state'),
            'monthly_income' => $this->validated('monthly_income'),
            'marital_status' => $this->validated('marital_status') ?: null,
            'budget_range' => $this->validated('budget_range') ?: null,
            'preferred_contact_time' => $this->validated('preferred_contact_time'),
            'message' => trim((string) $this->validated('message')) ?: null,
            'consents' => collect(ConsentType::cases())
                ->mapWithKeys(fn (ConsentType $type): array => [$type->value => $this->boolean($type->field())])
                ->all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'category' => __('lindung.form.category'),
            'full_name' => __('lindung.form.full_name'),
            'phone' => __('lindung.form.phone'),
            'email' => __('lindung.form.email'),
            'marital_status' => __('lindung.form.marital_status'),
            'budget_range' => __('lindung.form.budget_range'),
            'preferred_contact_time' => __('lindung.form.contact_time'),
            'message' => __('lindung.form.message'),
            'date_of_birth' => __('lindung.form.date_of_birth'),
            'smoker_status' => __('lindung.form.smoker_status'),
            'state' => __('lindung.form.state'),
            'monthly_income' => __('lindung.form.monthly_income'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ConsentType::PrivacyNotice->field().'.accepted' => __('lindung.form.consent_required'),
            ConsentType::ConsultationContact->field().'.accepted' => __('lindung.form.consent_required'),
            'date_of_birth.before_or_equal' => __('lindung.form.age_range', ['min' => self::MIN_AGE, 'max' => self::MAX_AGE]),
            'date_of_birth.after' => __('lindung.form.age_range', ['min' => self::MIN_AGE, 'max' => self::MAX_AGE]),
            'date_of_birth.date_format' => __('lindung.form.date_of_birth_invalid'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if (filled($phone = PhoneNumber::toE164($this->string('phone')->toString()))) {
            $this->merge(['phone' => $phone]);
        }
    }
}
