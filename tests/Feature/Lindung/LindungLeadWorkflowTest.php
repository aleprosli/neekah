<?php

use App\Enums\Lindung\AppointmentStatus;
use App\Enums\Lindung\AssignmentStatus;
use App\Enums\Lindung\ConsultationStatus;
use App\Enums\Lindung\FollowUpStatus;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadStatus;
use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\AuditLog;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Consultation;
use App\Models\Lindung\FollowUp;
use App\Models\Lindung\Lead;
use App\Models\Lindung\Staff;
use App\Notifications\Lindung\DailyAgenda;
use App\Notifications\Lindung\LeadAssigned;
use App\Notifications\Lindung\LeadsWaiting;
use App\Notifications\Lindung\ReassignmentRequested;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * A lead from assignment to consultation: who may move it, what each move
 * records, and that a consultant only ever sees their own leads.
 */
function assignableConsultant(): Consultant
{
    $consultant = Consultant::factory()->assignable()->create();
    Staff::factory()->role(StaffRole::Consultant)->for($consultant->user)->create();

    return $consultant;
}

function leadWith(Consultant $consultant, array $attributes = []): Lead
{
    return Lead::factory()->create(['assigned_consultant_id' => $consultant->id, 'status' => LeadStatus::Assigned, ...$attributes]);
}

beforeEach(function () {
    Notification::fake();
    $this->manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
});

it('assigns a lead, telling the consultant and recording who did it', function () {
    $consultant = assignableConsultant();
    $lead = Lead::factory()->create();

    $this->actingAs($this->manager)
        ->post(route('lindung.panel.leads.assign', $lead), ['consultant_id' => $consultant->id])
        ->assertSessionHasNoErrors();

    $lead->refresh();
    expect($lead->assigned_consultant_id)->toBe($consultant->id)
        ->and($lead->status)->toBe(LeadStatus::Assigned)
        ->and($lead->currentAssignment->assigned_by)->toBe($this->manager->id)
        ->and($lead->activities()->where('activity_type', LeadActivityType::Assigned)->exists())->toBeTrue()
        ->and(AuditLog::where('action', 'lead.assigned')->exists())->toBeTrue();

    Notification::assertSentTo($consultant->user, LeadAssigned::class);
});

it('keeps the earlier assignment when a lead is reassigned', function () {
    [$first, $second] = [assignableConsultant(), assignableConsultant()];
    $lead = Lead::factory()->create();

    $this->actingAs($this->manager)->post(route('lindung.panel.leads.assign', $lead), ['consultant_id' => $first->id]);
    $this->actingAs($this->manager)->post(route('lindung.panel.leads.assign', $lead), ['consultant_id' => $second->id]);

    $assignments = $lead->assignments()->orderBy('id')->get();
    expect($assignments)->toHaveCount(2)
        ->and($assignments[0]->assignment_status)->toBe(AssignmentStatus::Ended)
        ->and($assignments[0]->unassigned_at)->not->toBeNull()
        ->and($assignments[1]->consultant_id)->toBe($second->id)
        ->and($lead->fresh()->assigned_consultant_id)->toBe($second->id);
});

it('refuses to assign a consultant without a verified registration in force', function () {
    $unlicensed = Consultant::factory()->create(['appointment_status' => AppointmentStatus::Active]);
    $lead = Lead::factory()->create();

    $this->actingAs($this->manager)
        ->post(route('lindung.panel.leads.assign', $lead), ['consultant_id' => $unlicensed->id])
        ->assertSessionHasErrors('consultant_id');

    expect($lead->fresh()->assigned_consultant_id)->toBeNull();
    Notification::assertNothingSent();
});

it('does not let a consultant assign leads', function () {
    $consultant = assignableConsultant();

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.assign', Lead::factory()->create()), ['consultant_id' => $consultant->id])
        ->assertForbidden();
});

it('shows a consultant only the leads assigned to them', function () {
    $consultant = assignableConsultant();
    $mine = leadWith($consultant);
    $theirs = leadWith(assignableConsultant());
    Lead::factory()->create();

    $this->actingAs($consultant->user)
        ->getJson(route('lindung.panel.leads.data'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.reference', $mine->lead_reference);

    $this->actingAs($consultant->user)->get(route('lindung.panel.leads.show', $mine))->assertOk();
    $this->actingAs($consultant->user)->get(route('lindung.panel.leads.show', $theirs))->assertForbidden();
});

it('takes a suspended consultant off their leads', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);
    $consultant->update(['appointment_status' => AppointmentStatus::Suspended]);

    $this->actingAs($consultant->user)->get(route('lindung.panel.leads.show', $lead))->assertForbidden();
});

it('lets the consultant accept a lead, or ask for it to go to someone else', function () {
    $consultant = assignableConsultant();
    $lead = Lead::factory()->create();
    $this->actingAs($this->manager)->post(route('lindung.panel.leads.assign', $lead), ['consultant_id' => $consultant->id]);

    $this->actingAs($consultant->user)->post(route('lindung.panel.leads.accept', $lead))->assertSessionHasNoErrors();
    expect($lead->currentAssignment()->first()->assignment_status)->toBe(AssignmentStatus::Accepted);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.reassignment', $lead), ['reason' => 'Bercuti minggu ini'])
        ->assertSessionHasNoErrors();

    expect($lead->fresh()->assigned_consultant_id)->toBe($consultant->id);
    Notification::assertSentTo($this->manager, ReassignmentRequested::class);
});

it('moves an assigned lead to contacted when a call is logged, and keeps the note encrypted', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.activities.store', $lead), ['activity_type' => 'call', 'description' => 'Bercakap 10 minit'])
        ->assertSessionHasNoErrors();

    expect($lead->fresh()->status)->toBe(LeadStatus::Contacted)
        ->and(DB::table('lindung_lead_activities')->where('activity_type', 'call')->value('description'))->not->toContain('Bercakap');
});

it('refuses to log an activity type that only the system records', function () {
    $consultant = assignableConsultant();

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.activities.store', leadWith($consultant)), ['activity_type' => 'assigned', 'description' => 'x'])
        ->assertSessionHasErrors('activity_type');
});

it('limits a consultant to the statuses they may set by hand', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.status', $lead), ['status' => 'closed'])
        ->assertSessionHasErrors('status');

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.status', $lead), ['status' => 'not_proceeding', 'note' => 'Sudah ada pelan'])
        ->assertSessionHasNoErrors();

    expect($lead->fresh()->status)->toBe(LeadStatus::NotProceeding)
        ->and(AuditLog::where('action', 'lead.status_changed')->exists())->toBeTrue();
});

it('books and completes a consultation, moving the lead along', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);

    $this->actingAs($consultant->user)->post(route('lindung.panel.leads.consultations.store', $lead), [
        'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
        'consultation_type' => 'phone',
    ])->assertSessionHasNoErrors();

    $consultation = Consultation::sole();
    expect($consultation->consultant_id)->toBe($consultant->id)
        ->and($lead->fresh()->status)->toBe(LeadStatus::ConsultationScheduled);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.consultations.close', [$lead, $consultation]), ['outcome' => 'completed', 'notes' => 'Minat hibah'])
        ->assertSessionHasNoErrors();

    expect($consultation->fresh()->status)->toBe(ConsultationStatus::Completed)
        ->and($lead->fresh()->status)->toBe(LeadStatus::ConsultationCompleted)
        ->and(DB::table('lindung_consultations')->value('notes'))->not->toContain('hibah');
});

it('asks for a meeting link on an online consultation and refuses one in the past', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);

    $this->actingAs($consultant->user)->post(route('lindung.panel.leads.consultations.store', $lead), [
        'scheduled_at' => now()->subHour()->format('Y-m-d\TH:i'),
        'consultation_type' => 'online',
    ])->assertSessionHasErrors(['scheduled_at', 'meeting_link']);
});

it('refuses to book on a lead nobody holds or that is closed', function () {
    $closed = leadWith(assignableConsultant(), ['status' => LeadStatus::Closed]);
    $unassigned = Lead::factory()->create();
    $booking = ['scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'), 'consultation_type' => 'phone'];

    $this->actingAs($this->manager)->post(route('lindung.panel.leads.consultations.store', $closed), $booking)->assertSessionHasErrors('scheduled_at');
    $this->actingAs($this->manager)->post(route('lindung.panel.leads.consultations.store', $unassigned), $booking)->assertSessionHasErrors('scheduled_at');
});

it('never moves a lead backwards automatically', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant, ['status' => LeadStatus::ConsultationScheduled]);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.activities.store', $lead), ['activity_type' => 'whatsapp', 'description' => 'Peringatan temujanji']);

    expect($lead->fresh()->status)->toBe(LeadStatus::ConsultationScheduled);
});

it('adds and completes a follow-up for the lead\'s consultant', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);

    $this->actingAs($this->manager)->post(route('lindung.panel.leads.followups.store', $lead), [
        'title' => 'Hantar ringkasan pelan',
        'due_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
    ])->assertSessionHasNoErrors();

    $followUp = FollowUp::sole();
    expect($followUp->consultant_id)->toBe($consultant->id);

    $this->actingAs($consultant->user)
        ->post(route('lindung.panel.leads.followups.complete', [$lead, $followUp]))
        ->assertSessionHasNoErrors();

    expect($followUp->fresh()->status)->toBe(FollowUpStatus::Completed);
});

it('does not let one consultant touch another\'s follow-up', function () {
    $followUp = FollowUp::factory()->for(leadWith(assignableConsultant()))->create();
    $other = assignableConsultant();

    $this->actingAs($other->user)
        ->post(route('lindung.panel.leads.followups.complete', [$followUp->lead, $followUp]))
        ->assertForbidden();
});

it('shows a consultant their agenda on the dashboard', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);
    Consultation::factory()->for($lead)->for($consultant)->create();
    FollowUp::factory()->for($lead)->for($consultant)->create(['due_at' => now()->subHour()]);

    $this->actingAs($consultant->user)
        ->get(route('lindung.panel.dashboard'))
        ->assertOk()
        ->assertViewHas('agenda', fn (array $agenda): bool => $agenda['open_leads'] === 1
            && $agenda['consultations']->count() === 1
            && $agenda['follow_ups']->first()->isOverdue());
});

it('sends each consultant a morning agenda only when something is on', function () {
    $busy = assignableConsultant();
    $lead = leadWith($busy);
    Consultation::factory()->for($lead)->for($busy)->create(['scheduled_at' => today()->setTime(23, 0)]);
    FollowUp::factory()->for($lead)->for($busy)->create(['due_at' => now()->subDay()]);
    $idle = assignableConsultant();

    $this->artisan('neekah:lindung-agenda')->assertSuccessful();

    Notification::assertSentTo($busy->user, DailyAgenda::class, fn (DailyAgenda $agenda): bool => $agenda->consultations === 1 && $agenda->overdue === 1);
    Notification::assertNotSentTo($idle->user, DailyAgenda::class);
});

it('renders the lead workspace for a manager and its consultant', function () {
    $consultant = assignableConsultant();
    $lead = leadWith($consultant);
    Consultation::factory()->for($lead)->for($consultant)->create();
    FollowUp::factory()->for($lead)->for($consultant)->create();

    $this->actingAs($this->manager)->get(route('lindung.panel.leads.show', $lead))
        ->assertOk()->assertSee(__('lindung.panel.work.reassign'));
    $this->actingAs($consultant->user)->get(route('lindung.panel.leads.show', $lead))
        ->assertOk()->assertSee(__('lindung.panel.work.ask_reassign'))->assertDontSee(__('lindung.panel.work.reassign_to'));
});

it('shows a suspended consultant no list, no figures and no agenda', function () {
    $consultant = assignableConsultant();
    leadWith($consultant);
    $consultant->update(['appointment_status' => AppointmentStatus::Suspended]);

    $this->actingAs($consultant->user)->getJson(route('lindung.panel.leads.data'))->assertForbidden();
    $this->actingAs($consultant->user)->getJson(route('lindung.panel.applications.data'))->assertForbidden();
    $this->actingAs($consultant->user)->get(route('lindung.panel.reports.index'))->assertForbidden();
    $this->actingAs($consultant->user)->get(route('lindung.panel.dashboard'))->assertOk()->assertViewHas('agenda', null);
});

it('raises leads left waiting once, without customer details', function () {
    Lead::factory()->create(['submitted_at' => now()->subHours(5)]);
    Lead::factory()->create(['submitted_at' => now()->subHour()]);
    $consultant = assignableConsultant();
    $stale = Lead::factory()->create();
    $this->actingAs($this->manager)->post(route('lindung.panel.leads.assign', $stale), ['consultant_id' => $consultant->id]);
    $stale->currentAssignment()->update(['assigned_at' => now()->subDays(2)]);

    $this->artisan('neekah:lindung-watch')->assertSuccessful();
    $this->artisan('neekah:lindung-watch')->assertSuccessful();

    Notification::assertSentToTimes($this->manager, LeadsWaiting::class, 1);
    Notification::assertSentTo($this->manager, LeadsWaiting::class, fn (LeadsWaiting $waiting): bool => count($waiting->unassigned) === 1 && $waiting->unaccepted === [$stale->lead_reference]);
});
