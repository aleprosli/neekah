<?php

use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\ConsultationStatus;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadSource;
use App\Enums\Lindung\StaffRole;
use App\Models\Lindung\Application;
use App\Models\Lindung\AuditLog;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Consultation;
use App\Models\Lindung\Lead;
use App\Models\Lindung\LeadAssignment;
use App\Models\Lindung\Staff;
use App\Support\Lindung\LindungReport;
use App\Support\Lindung\ReportPeriod;
use Illuminate\Http\Request;

/**
 * The report follows the period's leads to wherever they have got, and every
 * figure and download respects who is asking.
 */
function lastThirtyDays(): ReportPeriod
{
    return ReportPeriod::fromRequest(Request::create('/', 'GET', ['period' => 'last_30_days']));
}

it('follows the period\'s leads through the funnel and works out the conversion', function () {
    $consultant = Consultant::factory()->assignable()->create();
    $issued = Lead::factory()->create(['submitted_at' => now()->subDays(3), 'assigned_consultant_id' => $consultant->id, 'source' => LeadSource::Facebook, 'utm_campaign' => 'raya-2026']);
    $issued->recordActivity(LeadActivityType::Call, $consultant->user);
    Consultation::factory()->for($issued)->for($consultant)->create(['status' => ConsultationStatus::Completed, 'completed_at' => now()]);
    Application::factory()->status(ApplicationStatus::Issued)->for($issued)->for($consultant)->create();
    Lead::factory()->count(3)->create(['submitted_at' => now()->subDays(2), 'source' => LeadSource::Website]);
    Lead::factory()->create(['submitted_at' => now()->subDays(60)]);

    $report = new LindungReport(lastThirtyDays());

    expect($report->totals())->toMatchArray(['leads' => 4, 'assigned' => 1, 'contacted' => 1, 'consulted' => 1, 'applied' => 1, 'issued' => 1, 'conversion' => 25.0])
        ->and(collect($report->funnel())->pluck('value')->all())->toBe([4, 1, 1, 1, 1])
        ->and($report->attribution()['campaigns'])->toHaveCount(1)
        ->and($report->attribution()['campaigns'][0])->toMatchArray(['label' => 'raya-2026', 'leads' => 1, 'issued' => 1, 'conversion' => 100.0]);
});

it('measures how fast a consultant first reaches the customer', function () {
    $consultant = Consultant::factory()->assignable()->create();
    $lead = Lead::factory()->create(['assigned_consultant_id' => $consultant->id]);
    LeadAssignment::create(['lead_id' => $lead->id, 'consultant_id' => $consultant->id, 'assigned_at' => now()->subHours(5), 'assignment_status' => 'accepted']);
    $lead->activities()->create(['user_id' => $consultant->user_id, 'activity_type' => LeadActivityType::WhatsApp, 'activity_at' => now()->subHours(3)]);

    $row = (new LindungReport(lastThirtyDays()))->consultants()[0];

    expect($row)->toMatchArray(['assigned' => 1, 'reached' => 1, 'response_hours' => 2.0]);
});

it('shows a consultant only their own figures, and no download', function () {
    $consultant = Consultant::factory()->assignable()->create();
    Staff::factory()->role(StaffRole::Consultant)->for($consultant->user)->create();
    Lead::factory()->create(['assigned_consultant_id' => $consultant->id]);
    Lead::factory()->count(2)->create();

    $this->actingAs($consultant->user)
        ->get(route('lindung.panel.reports.index'))
        ->assertOk()
        ->assertViewHas('totals', fn (array $totals): bool => $totals['leads'] === 1)
        ->assertViewHas('consultants', fn (array $rows): bool => count($rows) === 1)
        ->assertViewHas('canExport', false);

    $this->actingAs($consultant->user)->get(route('lindung.panel.reports.export', 'leads'))->assertForbidden();
});

it('keeps reports from editors and accounts without a role', function () {
    $editor = Staff::factory()->role(StaffRole::Editor)->create()->user;

    $this->actingAs($editor)->get(route('lindung.panel.reports.index'))->assertForbidden();
});

it('downloads the lead list without contact details and logs the download', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    $lead = Lead::factory()->create();

    $response = $this->actingAs($manager)->get(route('lindung.panel.reports.export', ['type' => 'leads', 'period' => 'last_7_days']));

    $csv = $response->assertOk()->streamedContent();
    expect($csv)->toContain($lead->lead_reference)
        ->not->toContain($lead->customer->full_name)
        ->not->toContain($lead->customer->phone)
        ->and(AuditLog::where('action', 'report.exported')->sole()->new_values)->toMatchArray(['report' => 'leads', 'rows' => 1]);
});

it('refuses an unknown download', function () {
    $this->actingAs(Staff::factory()->role(StaffRole::Manager)->create()->user)
        ->get(route('lindung.panel.reports.export', 'customers'))
        ->assertNotFound();
});

it('reads the period presets and falls back from a bad custom range', function () {
    $previous = ReportPeriod::fromRequest(Request::create('/', 'GET', ['period' => 'previous_month']));
    $backwards = ReportPeriod::fromRequest(Request::create('/', 'GET', ['period' => 'custom', 'from' => '2026-12-10', 'until' => '2026-12-01']));

    expect($previous->from->toDateString())->toBe(today()->subMonthNoOverflow()->startOfMonth()->toDateString())
        ->and($backwards->preset)->toBe('last_30_days');
});

it('defuses spreadsheet formulas a campaign link could carry into a download', function () {
    $manager = Staff::factory()->role(StaffRole::Manager)->create()->user;
    Lead::factory()->create(['utm_campaign' => '=HYPERLINK("http://evil.test","klik")']);

    $csv = $this->actingAs($manager)->get(route('lindung.panel.reports.export', 'leads'))->streamedContent();

    expect($csv)->toContain("'=HYPERLINK")->not->toContain(',"=HYPERLINK');
});
