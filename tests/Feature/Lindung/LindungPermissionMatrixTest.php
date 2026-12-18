<?php

use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Application;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Consultation;
use App\Models\Lindung\FollowUp;
use App\Models\Lindung\Lead;
use App\Models\Lindung\Staff;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

/**
 * Every Lindung panel route against every role. The consultant here holds
 * none of the fixture leads, so anything tied to a lead is refused to them;
 * their own leads are covered in LindungLeadWorkflowTest.
 *
 * A new panel route fails the last test until it is added to the table, so
 * nobody ships one without deciding who may use it.
 */
const LINDUNG_ROLES = ['editor', 'consultant', 'manager', 'admin', 'super'];

/**
 * @return array<string, array{0: string, 1: list<string>}> route name => [method, roles allowed]
 */
function lindungRouteMatrix(): array
{
    $everyone = LINDUNG_ROLES;
    $withLeads = ['consultant', 'manager', 'admin', 'super'];
    $managers = ['manager', 'admin', 'super'];
    $admins = ['admin', 'super'];

    return [
        'lindung.panel.dashboard' => ['get', $everyone],
        'lindung.panel.leads.index' => ['get', $withLeads],
        'lindung.panel.leads.data' => ['get', $withLeads],
        'lindung.panel.leads.show' => ['get', $managers],
        'lindung.panel.leads.assign' => ['post', $managers],
        'lindung.panel.leads.accept' => ['post', []],
        'lindung.panel.leads.reassignment' => ['post', []],
        'lindung.panel.leads.activities.store' => ['post', $managers],
        'lindung.panel.leads.status' => ['post', $managers],
        'lindung.panel.leads.consultations.store' => ['post', $managers],
        'lindung.panel.leads.consultations.close' => ['post', $managers],
        'lindung.panel.leads.followups.store' => ['post', $managers],
        'lindung.panel.leads.followups.complete' => ['post', $managers],
        'lindung.panel.leads.applications.store' => ['post', $managers],
        'lindung.panel.leads.applications.status' => ['post', $managers],
        'lindung.panel.applications.index' => ['get', $withLeads],
        'lindung.panel.applications.data' => ['get', $withLeads],
        'lindung.panel.reports.index' => ['get', $withLeads],
        'lindung.panel.reports.export' => ['get', $managers],
        'lindung.panel.consultants.index' => ['get', $managers],
        'lindung.panel.consultants.store' => ['put', $admins],
        'lindung.panel.consultants.edit' => ['get', $managers],
        'lindung.panel.consultants.update' => ['put', $admins],
        'lindung.panel.consultants.licenses.store' => ['put', $admins],
        'lindung.panel.consultants.licenses.review' => ['post', $admins],
        'lindung.panel.staff.index' => ['get', $admins],
        'lindung.panel.staff.store' => ['put', $admins],
        'lindung.panel.staff.destroy' => ['delete', $admins],
        'lindung.panel.audit.index' => ['get', $admins],
        'lindung.panel.audit.data' => ['get', $admins],
        'lindung.panel.settings.edit' => ['get', $admins],
        'lindung.panel.settings.update' => ['put', $admins],
    ];
}

function lindungUserFor(string $role): User
{
    return match ($role) {
        'editor' => Staff::factory()->role(StaffRole::Editor)->create()->user,
        'consultant' => tap(Consultant::factory()->assignable()->create(), fn (Consultant $consultant) => Staff::factory()->role(StaffRole::Consultant)->for($consultant->user)->create())->user,
        'manager' => Staff::factory()->role(StaffRole::Manager)->create()->user,
        'admin' => Staff::factory()->role(StaffRole::Admin)->create()->user,
        'super' => User::factory()->admin()->create(),
    };
}

/**
 * Fresh records for one role's run, so what an earlier request changed
 * cannot turn a later refusal into a 404.
 *
 * @return array<string, array<string, mixed>>
 */
function lindungRouteParameters(): array
{
    $owner = Consultant::factory()->assignable()->create();
    $lead = Lead::factory()->create(['assigned_consultant_id' => $owner->id]);
    $consultation = Consultation::factory()->for($lead)->for($owner)->create();
    $followUp = FollowUp::factory()->for($lead)->for($owner)->create();
    $application = Application::factory()->for($lead)->for($owner)->create();

    return [
        'lindung.panel.leads.show' => ['lead' => $lead],
        'lindung.panel.leads.assign' => ['lead' => $lead],
        'lindung.panel.leads.accept' => ['lead' => $lead],
        'lindung.panel.leads.reassignment' => ['lead' => $lead],
        'lindung.panel.leads.activities.store' => ['lead' => $lead],
        'lindung.panel.leads.status' => ['lead' => $lead],
        'lindung.panel.leads.consultations.store' => ['lead' => $lead],
        'lindung.panel.leads.consultations.close' => ['lead' => $lead, 'consultation' => $consultation],
        'lindung.panel.leads.followups.store' => ['lead' => $lead],
        'lindung.panel.leads.followups.complete' => ['lead' => $lead, 'followUp' => $followUp],
        'lindung.panel.leads.applications.store' => ['lead' => $lead],
        'lindung.panel.leads.applications.status' => ['lead' => $lead, 'application' => $application],
        'lindung.panel.reports.export' => ['type' => 'leads'],
        'lindung.panel.consultants.edit' => ['consultant' => $owner],
        'lindung.panel.consultants.update' => ['consultant' => $owner],
        'lindung.panel.consultants.licenses.store' => ['consultant' => $owner],
        'lindung.panel.consultants.licenses.review' => ['consultant' => $owner, 'license' => $owner->licenses()->first()],
        'lindung.panel.staff.destroy' => ['staff' => Staff::factory()->create()],
    ];
}

it('lets each role use exactly the panel routes meant for it', function (string $role) {
    Notification::fake();
    $user = lindungUserFor($role);
    $parameters = lindungRouteParameters();
    $wrong = [];

    // Reads first, so no write changes what a later read finds.
    $matrix = collect(lindungRouteMatrix())->sortBy(fn (array $spec): int => $spec[0] === 'get' ? 0 : 1);

    foreach ($matrix as $name => [$method, $allowed]) {
        $status = $this->actingAs($user)->{$method}(route($name, $parameters[$name] ?? []))->getStatusCode();
        $expected = in_array($role, $allowed, true);

        if ($expected ? in_array($status, [403, 404], true) || $status >= 500 : $status !== 403) {
            $wrong[] = "{$name}: {$status}";
        }
    }

    expect($wrong)->toBe([]);
})->with(LINDUNG_ROLES);

it('keeps out guests and accounts without a Lindung role on every panel route', function () {
    $parameters = lindungRouteParameters();
    $nobody = User::factory()->create();

    foreach (lindungRouteMatrix() as $name => [$method]) {
        $this->{$method}(route($name, $parameters[$name] ?? []))->assertRedirect(route('login'));
        $this->actingAs($nobody)->{$method}(route($name, $parameters[$name] ?? []))->assertForbidden();
        auth()->logout();
    }
});

it('has decided who may use every panel route', function () {
    $registered = collect(Route::getRoutes()->getRoutesByName())
        ->keys()
        ->filter(fn (string $name): bool => str_starts_with($name, 'lindung.panel.'))
        ->sort()->values()->all();

    expect($registered)->toBe(collect(lindungRouteMatrix())->keys()->sort()->values()->all());
});
