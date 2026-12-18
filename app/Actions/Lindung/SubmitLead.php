<?php

namespace App\Actions\Lindung;

use App\Enums\Lindung\BudgetRange;
use App\Enums\Lindung\ConsentType;
use App\Enums\Lindung\ContactTime;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadSource;
use App\Enums\Lindung\LeadStatus;
use App\Enums\Lindung\MaritalStatus;
use App\Enums\Lindung\MonthlyIncome;
use App\Enums\Lindung\SmokerStatus;
use App\Jobs\SendTelegramAlert;
use App\Models\Lindung\Category;
use App\Models\Lindung\Consent;
use App\Models\Lindung\Customer;
use App\Models\Lindung\Lead;
use App\Models\User;
use App\Notifications\Lindung\LeadReceived;
use App\Support\Lindung\LindungRecipients;
use App\Support\Lindung\LindungSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * A consultation request from the public form: the customer, the lead, the
 * consent evidence and the first line of the timeline, written together or
 * not at all. Notifications go out after the commit.
 *
 * The same person asking again about the same category while their earlier
 * enquiry is still open joins that enquiry instead of opening a second one,
 * so a double tap or an impatient resubmission never becomes two leads.
 */
class SubmitLead
{
    public function __construct(private readonly LindungSettings $settings) {}

    /**
     * @param  array{full_name: string, phone: string, email?: string|null, date_of_birth?: string, smoker_status?: string, state?: string, monthly_income?: string, marital_status?: string|null, budget_range?: string|null, preferred_contact_time: string, message?: string|null, consents: array<string, bool>}  $input
     * @param  array{utm_source?: string|null, utm_medium?: string|null, utm_campaign?: string|null, utm_content?: string|null, landing_page?: string|null, referrer_url?: string|null}  $attribution
     */
    public function handle(Category $category, array $input, array $attribution, ?User $user): Lead
    {
        $lead = Cache::lock('lindung-lead:'.sha1($input['phone'].'|'.$category->id), 10)
            ->block(5, fn (): Lead => DB::transaction(fn (): Lead => $this->write($category, $input, $attribution, $user)));

        $this->announce($lead);

        return $lead;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, string|null>  $attribution
     */
    private function write(Category $category, array $input, array $attribution, ?User $user): Lead
    {
        $customer = Customer::query()
            ->where('phone', $input['phone'])
            ->when($user, fn ($query) => $query->where('user_id', $user->id), fn ($query) => $query->whereNull('user_id'))
            ->first() ?? new Customer(['phone' => $input['phone'], 'user_id' => $user?->id]);

        $given = [
            'full_name' => $input['full_name'],
            'email' => $input['email'] ?? null,
            'date_of_birth' => $input['date_of_birth'] ?? null,
            'smoker_status' => isset($input['smoker_status']) ? SmokerStatus::from($input['smoker_status']) : null,
            'state' => $input['state'] ?? null,
            'monthly_income' => isset($input['monthly_income']) ? MonthlyIncome::from($input['monthly_income']) : null,
            'marital_status' => isset($input['marital_status']) ? MaritalStatus::from($input['marital_status']) : null,
        ];

        $conflicts = $this->fillCustomer($customer, $given, trusted: $user !== null);

        $details = array_filter([
            'budget_range' => isset($input['budget_range']) ? BudgetRange::from($input['budget_range']) : null,
            'preferred_contact_time' => ContactTime::from($input['preferred_contact_time']),
            'enquiry_purpose' => $input['message'] ?? null,
        ], fn (mixed $value): bool => $value !== null);

        $lead = $customer->leads()->open()->where('category_id', $category->id)->latest('id')->first();

        if ($lead) {
            $lead->update($details);
            $lead->activities()->create([
                'activity_type' => LeadActivityType::Resubmitted,
                'description' => $conflicts === [] ? null : __('lindung.panel.leads.details_differ', [
                    'fields' => implode(', ', array_map(fn (string $field): string => __('lindung.form.'.$field), $conflicts)),
                ]),
                'activity_at' => now(),
            ]);
        } else {
            $lead = $customer->leads()->create([
                ...$details,
                'lead_reference' => Lead::newReference(),
                'category_id' => $category->id,
                'source' => LeadSource::fromAttribution($attribution['utm_source'] ?? null, $attribution['utm_medium'] ?? null, $attribution['referrer_url'] ?? null),
                'status' => LeadStatus::New,
                'submitted_at' => now(),
                ...$attribution,
            ]);
            $lead->activities()->create(['activity_type' => LeadActivityType::Submitted, 'activity_at' => now()]);
        }

        $this->recordConsents($customer, $lead, $input['consents']);

        return $lead;
    }

    /**
     * Every choice is stored, the optional ones included, with the notice
     * version and a hash of the exact sentence shown in that language.
     *
     * @param  array<string, bool>  $choices
     */
    private function recordConsents(Customer $customer, Lead $lead, array $choices): void
    {
        foreach (ConsentType::cases() as $type) {
            Consent::create([
                'customer_id' => $customer->id,
                'lead_id' => $lead->id,
                'consent_type' => $type,
                'consent_version' => $this->settings->noticeVersion(),
                'consent_text_hash' => Consent::hashText($type->text()),
                'locale' => app()->getLocale(),
                'accepted' => (bool) ($choices[$type->value] ?? false),
                'ip_address' => request()->ip(),
                'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
                'accepted_at' => now(),
            ]);
        }
    }

    /**
     * Save what the customer gave. A guest is known only by a phone number
     * anyone can type, so a guest's later submission fills in what is missing
     * but never replaces what is already there: otherwise a stranger could
     * redirect someone's consultation emails to their own address. What
     * differed is named (not repeated) on the lead, for the consultant to
     * check by phone. A signed-in customer is updating their own record.
     *
     * @param  array<string, mixed>  $given
     * @return list<string> the fields a guest tried to change
     */
    private function fillCustomer(Customer $customer, array $given, bool $trusted): array
    {
        $given = array_filter($given, fn (mixed $value): bool => $value !== null && $value !== '');

        if ($trusted || ! $customer->exists) {
            $customer->fill($given)->save();

            return [];
        }

        $conflicts = [];

        foreach ($given as $field => $value) {
            $current = $customer->getAttribute($field);

            if (blank($current)) {
                $customer->setAttribute($field, $value);
            } elseif ($this->comparable($current) !== $this->comparable($value)) {
                $conflicts[] = $field;
            }
        }

        $customer->save();

        return $conflicts;
    }

    private function comparable(mixed $value): string
    {
        return mb_strtolower(trim((string) match (true) {
            $value instanceof \BackedEnum => $value->value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
            default => $value,
        }));
    }

    /**
     * A new lead is told to the people who assign leads, and to the admin
     * Telegram chat. Neither carries the customer's name, phone or message:
     * those are read in the panel, where reading them is logged.
     */
    private function announce(Lead $lead): void
    {
        if (! $lead->wasRecentlyCreated) {
            return;
        }

        Notification::send(LindungRecipients::managers(), new LeadReceived($lead));

        SendTelegramAlert::about('🛡️ <b>Neekah Lindung: new consultation request</b>', [
            'Reference' => $lead->lead_reference,
            'Category' => $lead->category->name,
            'Source' => $lead->source->label(),
            'Open' => route('lindung.panel.leads.show', $lead),
        ]);
    }
}
