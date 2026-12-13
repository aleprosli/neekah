<?php

use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\LeadStatus;
use App\Enums\Lindung\ProductStatus;
use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Application;
use App\Models\Lindung\AuditLog;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Customer;
use App\Models\Lindung\Lead;
use App\Models\Lindung\Product;
use App\Models\Lindung\Staff;
use App\Models\User;
use App\Notifications\Lindung\ApplicationStatusChanged;
use App\Notifications\Lindung\ConsultationBooked;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Applications: who records which status, the operator-confirmed ones apart,
 * and what the lead and the customer see as a result.
 */
function applicationConsultant(): Consultant
{
    $consultant = Consultant::factory()->assignable()->create();
    Staff::factory()->role(StaffRole::Consultant)->for($consultant->user)->create();

    return $consultant;
}

function workedLead(Consultant $consultant, ?Customer $customer = null): Lead
{
    return Lead::factory()->for($customer ?? Customer::factory())->create([
        'assigned_consultant_id' => $consultant->id,
        'status' => LeadStatus::ConsultationCompleted,
    ]);
}

beforeEach(function () {
    Notification::fake();
    $this->manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
});

it('opens an application on a lead, for its consultant, and moves the lead on', function () {
    $consultant = applicationConsultant();
    $lead = workedLead($consultant);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.applications.store', $lead), ['plan_name' => 'Pelan Hibah Keluarga'])
        ->assertSessionHasNoErrors();

    $application = Application::sole();
    expect($application->application_reference)->toMatch('/^NLA-[A-Z2-9]{8}$/')
        ->and($application->consultant_id)->toBe($consultant->id)
        ->and($application->customer_id)->toBe($lead->customer_id)
        ->and($application->status)->toBe(ApplicationStatus::InProgress)
        ->and($application->statusLogs()->count())->toBe(1)
        ->and($lead->fresh()->status)->toBe(LeadStatus::ApplicationInProgress)
        ->and(AuditLog::where('action', 'application.opened')->exists())->toBeTrue();
});

it('only offers published products of the lead\'s own category', function () {
    $consultant = applicationConsultant();
    $lead = workedLead($consultant);
    $draft = Product::factory()->for($lead->category)->create(['approval_status' => ProductStatus::Draft]);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.applications.store', $lead), ['product_id' => $draft->id])
        ->assertSessionHasErrors('product_id');

    $published = Product::factory()->published()->for($lead->category)->create();
    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.applications.store', $lead), ['product_id' => $published->id])
        ->assertSessionHasNoErrors();

    expect(Application::sole()->planLabel())->toBe($published->name);
});

it('lets a consultant record the agency\'s progress but not what the operator decides', function () {
    $consultant = applicationConsultant();
    $application = Application::factory()->for(workedLead($consultant))->for($consultant)->create();

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.applications.status', [$application->lead, $application]), ['status' => 'submitted', 'operator_reference' => 'OP-778'])
        ->assertSessionHasNoErrors();

    expect($application->fresh())
        ->status->toBe(ApplicationStatus::Submitted)
        ->submitted_at->not->toBeNull()
        ->operator_reference->toBe('OP-778')
        ->and($application->lead->fresh()->status)->toBe(LeadStatus::Submitted);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.applications.status', [$application->lead, $application]), ['status' => 'approved', 'confirmed_with_operator' => '1', 'note' => 'x'])
        ->assertSessionHasErrors('status');
});

it('asks a manager to confirm an operator decision, and marks it confirmed', function () {
    $consultant = applicationConsultant();
    $application = Application::factory()->status(ApplicationStatus::Submitted)->for(workedLead($consultant))->for($consultant)->create();
    $route = route('lindung.panel.leads.applications.status', [$application->lead, $application]);

    $this->actingAs($this->manager)->post($route, ['status' => 'issued'])
        ->assertSessionHasErrors(['confirmed_with_operator', 'note', 'operator_reference']);

    $this->actingAs($this->manager)->post($route, [
        'status' => 'issued',
        'operator_reference' => 'CERT-2026-0091',
        'confirmed_with_operator' => '1',
        'note' => 'Emel pengendali 12 Dis',
    ])->assertSessionHasNoErrors();

    $log = $application->statusLogs()->latest('id')->first();
    expect($log->operator_confirmed)->toBeTrue()
        ->and($log->changed_by)->toBe($this->manager->id)
        ->and(DB::table('lindung_application_status_logs')->where('id', $log->id)->value('note'))->not->toContain('Emel')
        ->and($application->fresh()->issued_at)->not->toBeNull()
        ->and($application->lead->fresh()->status)->toBe(LeadStatus::Issued);
});

it('does not move a finished application', function () {
    $consultant = applicationConsultant();
    $application = Application::factory()->status(ApplicationStatus::Withdrawn)->for(workedLead($consultant))->for($consultant)->create();

    $this->actingAs($this->manager)
        ->post(route('lindung.panel.leads.applications.status', [$application->lead, $application]), ['status' => 'in_progress'])
        ->assertSessionHasErrors('status');
});

it('tells the customer about their application once it is past the draft', function () {
    $consultant = applicationConsultant();
    $account = User::factory()->create();
    $lead = workedLead($consultant, Customer::factory()->for($account)->create());
    $application = Application::factory()->for($lead)->for($consultant)->create();

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.applications.status', [$lead, $application]), ['status' => 'submitted']);

    Notification::assertSentTo($account, ApplicationStatusChanged::class);
});

it('emails a guest customer when their consultation is booked', function () {
    $consultant = applicationConsultant();
    $lead = workedLead($consultant, Customer::factory()->create(['email' => 'tetamu@example.com']));
    $lead->update(['status' => LeadStatus::Contacted]);

    $this->actingAs($consultant->user)->post(route('lindung.panel.leads.consultations.store', $lead), [
        'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'consultation_type' => 'phone',
    ])->assertSessionHasNoErrors();

    Notification::assertSentOnDemand(ConsultationBooked::class, fn ($notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'tetamu@example.com');
});

it('lists every application for a manager and only their own for a consultant', function () {
    $consultant = applicationConsultant();
    $mine = Application::factory()->for(workedLead($consultant))->for($consultant)->create();
    $other = applicationConsultant();
    Application::factory()->for(workedLead($other))->for($other)->create();

    $this->actingAs($this->manager)->getJson(route('lindung.panel.applications.data'))->assertJsonCount(2, 'data');
    $this->actingAs($consultant->user)->getJson(route('lindung.panel.applications.data'))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.reference', $mine->application_reference);
});

it('does not let another consultant move an application', function () {
    $consultant = applicationConsultant();
    $application = Application::factory()->for(workedLead($consultant))->for($consultant)->create();

    $this->actingAs(applicationConsultant()->user)
        ->post(route('lindung.panel.leads.applications.status', [$application->lead, $application]), ['status' => 'submitted'])
        ->assertForbidden();
});
