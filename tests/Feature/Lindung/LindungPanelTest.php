<?php

use App\Enums\Lindung\LeadStatus;
use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\AuditLog;
use App\Models\Lindung\Customer;
use App\Models\Lindung\Lead;
use App\Models\Lindung\Staff;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Who may do what in the Lindung panel. A Neekah admin is Super Admin; every
 * other role comes from lindung_staff, whatever the account's UserRole is.
 */
dataset('lindung abilities', [
    'super admin' => [fn () => User::factory()->admin()->create(), true, true],
    'lindung admin' => [fn () => Staff::factory()->role(StaffRole::Admin)->create()->user, true, true],
    'manager' => [fn () => Staff::factory()->role(StaffRole::Manager)->create()->user, true, false],
    'editor' => [fn () => Staff::factory()->role(StaffRole::Editor)->create()->user, false, false],
    'consultant' => [fn () => Staff::factory()->role(StaffRole::Consultant)->create()->user, false, false],
    'couple without a role' => [fn () => User::factory()->create(), false, false],
]);

it('gives each role exactly its abilities', function (Closure $makeUser, bool $seesAllLeads, bool $administers) {
    $user = $makeUser();

    expect($user->can('viewAny', Lead::class))->toBe($seesAllLeads)
        ->and($user->can('viewAny', Staff::class))->toBe($administers)
        ->and($user->can('viewAny', AuditLog::class))->toBe($administers)
        ->and(Gate::forUser($user)->allows('manageLindungSettings'))->toBe($administers);
})->with('lindung abilities');

it('sends a guest to sign in', function () {
    $this->get(route('lindung.panel.dashboard'))->assertRedirect(route('login'));
});

it('refuses an account with no lindung role', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('lindung.panel.dashboard'))
        ->assertForbidden();
});

it('lets a consultant into the panel but not the full lead list', function () {
    $consultant = Staff::factory()->role(StaffRole::Consultant)->create()->user;

    $this->actingAs($consultant)->get(route('lindung.panel.dashboard'))->assertOk();
    $this->actingAs($consultant)->get(route('lindung.panel.leads.index'))->assertForbidden();
    $this->actingAs($consultant)->get(route('lindung.panel.leads.data'))->assertForbidden();
});

it('shows a manager the dashboard figures, counting leads and customers apart', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    $customer = Customer::factory()->create();
    Lead::factory()->count(2)->for($customer)->create();

    $this->actingAs($manager)
        ->get(route('lindung.panel.dashboard'))
        ->assertOk()
        ->assertViewHas('kpis', fn (array $kpis): bool => $kpis[0]['value'] === 2 && $kpis[4]['value'] === 1);
});

it('lists and searches leads for a manager', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    $wanted = Lead::factory()->for(Customer::factory()->state(['full_name' => 'Siti Hajar']))->create();
    Lead::factory()->for(Customer::factory()->state(['full_name' => 'Ahmad Faiz']))->create();

    $this->actingAs($manager)
        ->getJson(route('lindung.panel.leads.data', ['search' => 'Hajar']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.reference', $wanted->lead_reference);
});

it('filters leads by status', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    Lead::factory()->create();
    $closed = Lead::factory()->status(LeadStatus::Closed)->create();

    $this->actingAs($manager)
        ->getJson(route('lindung.panel.leads.data', ['status' => 'closed']))
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.reference', $closed->lead_reference);
});

it('logs every time a lead is opened', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    $lead = Lead::factory()->create();

    $this->actingAs($manager)
        ->get(route('lindung.panel.leads.show', $lead))
        ->assertOk()
        ->assertSee($lead->customer->full_name);

    expect(AuditLog::sole())
        ->action->toBe('lead.viewed')
        ->user_id->toBe($manager->id)
        ->record_id->toBe($lead->id);
});

it('addresses a lead by its reference, never by its id', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    $lead = Lead::factory()->create();

    $this->actingAs($manager)->get('/lindung/panel/lead/'.$lead->id)->assertNotFound();
});

it('lets nobody change or delete an audit entry', function () {
    $log = AuditLog::create(['action' => 'lead.viewed']);

    expect(fn () => $log->update(['action' => 'something.else']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class);
});
