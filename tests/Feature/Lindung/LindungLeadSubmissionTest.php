<?php

use App\Enums\Lindung\ConsentType;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadSource;
use App\Enums\Lindung\LeadStatus;
use App\Enums\Lindung\MonthlyIncome;
use App\Enums\Lindung\SmokerStatus;
use App\Enums\Lindung\StaffRole;
use App\Jobs\SendTelegramAlert;
use App\Models\Lindung\Consent;
use App\Models\Lindung\Customer;
use App\Models\Lindung\Lead;
use App\Models\Lindung\Staff;
use App\Models\User;
use App\Notifications\Lindung\LeadReceived;
use App\Support\Lindung\LindungSettings;
use App\Support\TelegramSettings;
use Database\Seeders\LindungCategorySeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->seed(LindungCategorySeeder::class);
    app(LindungSettings::class)->save(['enabled' => true, 'notice_version' => '2026-12']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function consultationRequest(array $overrides = []): array
{
    return [
        'category' => 'hibah',
        'full_name' => 'Nur Aisyah binti Ahmad',
        'phone' => '012-345 6789',
        'email' => 'aisyah@example.com',
        'smoker_status' => 'non_smoker',
        'date_of_birth' => today()->subYears(30)->toDateString(),
        'state' => 'Selangor',
        'monthly_income' => '4000_6000',
        'marital_status' => 'married',
        'budget_range' => '100_200',
        'preferred_contact_time' => 'evening',
        'message' => 'Saya mahu fahami hibah untuk anak-anak.',
        'consent_privacy_notice' => '1',
        'consent_consultation_contact' => '1',
        ...$overrides,
    ];
}

it('records the customer, the lead, every consent choice and the first timeline entry', function () {
    $response = $this->post(route('lindung.leads.store'), consultationRequest());

    $lead = Lead::sole();
    $response->assertRedirect(route('lindung.received'))->assertSessionHas('lindung.reference', $lead->lead_reference);

    expect($lead->lead_reference)->toMatch('/^NL-[A-Z2-9]{8}$/')
        ->and($lead->status)->toBe(LeadStatus::New)
        ->and($lead->category->slug)->toBe('hibah')
        ->and($lead->customer->full_name)->toBe('Nur Aisyah binti Ahmad')
        ->and($lead->customer->phone)->toBe('+60123456789')
        ->and($lead->customer->user_id)->toBeNull()
        ->and($lead->activities->sole()->activity_type)->toBe(LeadActivityType::Submitted);

    $consents = Consent::all()->keyBy(fn (Consent $consent): string => $consent->consent_type->value);
    expect($consents)->toHaveCount(3)
        ->and($consents['privacy_notice']->accepted)->toBeTrue()
        ->and($consents['consultation_contact']->accepted)->toBeTrue()
        ->and($consents['marketing']->accepted)->toBeFalse()
        ->and($consents['privacy_notice']->consent_version)->toBe('2026-12')
        ->and($consents['privacy_notice']->consent_text_hash)->toBe(Consent::hashText(ConsentType::PrivacyNotice->text()));

    $this->get(route('lindung.received'))->assertOk()->assertSee($lead->lead_reference);
});

it('keeps the free-text message encrypted at rest', function () {
    $this->post(route('lindung.leads.store'), consultationRequest());

    expect(DB::table('lindung_leads')->value('enquiry_purpose'))->not->toContain('hibah untuk anak-anak')
        ->and(Lead::sole()->enquiry_purpose)->toBe('Saya mahu fahami hibah untuk anak-anak.');
});

it('refuses a request without the two required consents', function () {
    $this->post(route('lindung.leads.store'), consultationRequest([
        'consent_privacy_notice' => null,
        'consent_consultation_contact' => null,
    ]))->assertSessionHasErrors([
        'consent_privacy_notice' => 'Persetujuan ini diperlukan untuk kami mengendalikan permintaan anda.',
        'consent_consultation_contact' => 'Persetujuan ini diperlukan untuk kami mengendalikan permintaan anda.',
    ]);

    expect(Lead::count())->toBe(0);
});

it('requires a category, a name, a phone number and a contact time', function () {
    $this->post(route('lindung.leads.store'), [])
        ->assertSessionHasErrors(['category', 'full_name', 'phone', 'preferred_contact_time']);
});

it('refuses a number that is not a phone number', function () {
    $this->post(route('lindung.leads.store'), consultationRequest(['phone' => '12345']))
        ->assertSessionHasErrors('phone');
});

it('joins a repeat request to the open lead instead of opening a second one', function () {
    $this->post(route('lindung.leads.store'), consultationRequest());
    $this->post(route('lindung.leads.store'), consultationRequest(['message' => 'Boleh hubungi selepas 8 malam?']));

    $lead = Lead::sole();
    expect($lead->enquiry_purpose)->toBe('Boleh hubungi selepas 8 malam?')
        ->and($lead->activities->pluck('activity_type')->all())->toEqualCanonicalizing([LeadActivityType::Submitted, LeadActivityType::Resubmitted])
        ->and(Consent::count())->toBe(6);
});

it('opens a new lead when the earlier one is already closed', function () {
    $this->post(route('lindung.leads.store'), consultationRequest());
    Lead::sole()->update(['status' => LeadStatus::NotProceeding]);

    $this->post(route('lindung.leads.store'), consultationRequest());

    expect(Lead::count())->toBe(2)->and(Customer::count())->toBe(1);
});

it('links the request to the signed-in account that sent it', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('lindung.leads.store'), consultationRequest());

    expect(Customer::sole()->user_id)->toBe($user->id);
});

it('works out the source from the campaign tags the visitor arrived with', function () {
    $this->get(route('lindung.index', ['utm_source' => 'facebook', 'utm_campaign' => 'hibah-dis']));
    $this->get(route('lindung.categories.show', ['category' => 'hibah', 'utm_source' => 'tiktok']));

    $this->post(route('lindung.leads.store'), consultationRequest());

    $lead = Lead::sole();
    expect($lead->source)->toBe(LeadSource::Facebook)
        ->and($lead->utm_campaign)->toBe('hibah-dis')
        ->and($lead->landing_page)->toBe(route('lindung.index'));
});

it('notifies lindung admins and managers, not consultants', function () {
    Notification::fake();
    $admin = Staff::factory()->role(StaffRole::Admin)->create()->user;
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    $consultant = Staff::factory()->role(StaffRole::Consultant)->create()->user;

    $this->post(route('lindung.leads.store'), consultationRequest());

    Notification::assertSentTo([$admin, $manager], LeadReceived::class);
    Notification::assertNotSentTo($consultant, LeadReceived::class);
});

it('notifies the neekah admins while nobody has been appointed', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->post(route('lindung.leads.store'), consultationRequest());

    Notification::assertSentTo($admin, LeadReceived::class);
});

it('notifies once per lead, not again for a repeat request', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();

    $this->post(route('lindung.leads.store'), consultationRequest());
    $this->post(route('lindung.leads.store'), consultationRequest());

    Notification::assertSentToTimes($admin, LeadReceived::class, 1);
});

it('tells the telegram chat about the lead without the customer details', function () {
    Queue::fake();
    app(TelegramSettings::class)->save(['enabled' => true, 'bot_token' => 'bot-token', 'chat_id' => '-100123']);

    $this->post(route('lindung.leads.store'), consultationRequest());

    Queue::assertPushed(SendTelegramAlert::class, function (SendTelegramAlert $job): bool {
        $text = (fn () => $this->text())->call($job);

        return str_contains($text, Lead::sole()->lead_reference)
            && str_contains($text, 'Hibah Takaful')
            && ! str_contains($text, 'Nur Aisyah')
            && ! str_contains($text, '60123456789')
            && ! str_contains($text, 'aisyah@example.com');
    });
});

it('keeps the basics on the customer for the consultant', function () {
    $this->post(route('lindung.leads.store'), consultationRequest(['smoker_status' => 'smoker', 'state' => 'Johor']));

    expect(Customer::sole())
        ->smoker_status->toBe(SmokerStatus::Smoker)
        ->state->toBe('Johor')
        ->monthly_income->toBe(MonthlyIncome::From4000To6000)
        ->date_of_birth->toDateString()->toBe(today()->subYears(30)->toDateString());
});

it('requires the basics and refuses an age outside what a plan covers', function (array $overrides, string $field) {
    $this->post(route('lindung.leads.store'), consultationRequest($overrides))->assertSessionHasErrors($field);

    expect(Lead::count())->toBe(0);
})->with([
    'no smoking status' => [['smoker_status' => ''], 'smoker_status'],
    'no date of birth' => [['date_of_birth' => ''], 'date_of_birth'],
    'impossible date' => [['date_of_birth' => '1990-02-31'], 'date_of_birth'],
    'under 18' => [['date_of_birth' => today()->subYears(18)->addDay()->toDateString()], 'date_of_birth'],
    'over 70' => [['date_of_birth' => today()->subYears(71)->toDateString()], 'date_of_birth'],
    'unknown negeri' => [['state' => 'Atlantis'], 'state'],
    'no income band' => [['monthly_income' => ''], 'monthly_income'],
]);

it('never lets a guest replace the details already held for a phone number', function () {
    $this->post(route('lindung.leads.store'), consultationRequest(['email' => 'aisyah@example.com']));
    $this->post(route('lindung.leads.store'), consultationRequest(['full_name' => 'Orang Lain', 'email' => 'penyerang@example.com']));

    expect(Customer::sole())
        ->full_name->toBe('Nur Aisyah binti Ahmad')
        ->email->toBe('aisyah@example.com');

    $note = Lead::sole()->activities()->latest('id')->first()->description;
    expect($note)->toContain(__('lindung.form.email'))->not->toContain('penyerang');
});

it('lets a guest fill in what was missing', function () {
    $this->post(route('lindung.leads.store'), consultationRequest(['email' => '']));
    $this->post(route('lindung.leads.store'), consultationRequest(['email' => 'baru@example.com']));

    expect(Customer::sole()->email)->toBe('baru@example.com');
});

it('lets a signed-in customer update their own details', function () {
    $account = User::factory()->create();

    $this->actingAs($account)->post(route('lindung.leads.store'), consultationRequest());
    $this->actingAs($account)->post(route('lindung.leads.store'), consultationRequest(['email' => 'emel-baru@example.com']));

    expect(Customer::sole()->email)->toBe('emel-baru@example.com');
});
