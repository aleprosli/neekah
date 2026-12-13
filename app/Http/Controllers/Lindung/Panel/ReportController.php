<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\RecordAudit;
use App\Http\Controllers\Controller;
use App\Models\Lindung\Lead;
use App\Support\Lindung\LindungReport;
use App\Support\Lindung\ReportPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Analytics, consultant performance and marketing attribution for a period.
 * A consultant sees only their own figures. Downloads are for those who
 * assign leads, carry no customer contact details, and are logged.
 */
class ReportController extends Controller
{
    /** What can be downloaded, as the export route's {type}. */
    public const EXPORTS = ['leads', 'consultants', 'sources', 'campaigns'];

    public function index(Request $request): View
    {
        Gate::authorize('viewLindungReports');

        $report = $this->report($request);

        return view('lindung.panel.reports.index', [
            'report' => $report,
            'period' => $report->period,
            'totals' => $report->totals(),
            'trend' => $report->trend(),
            'funnel' => $report->funnel(),
            'byCategory' => $report->byCategory(),
            'attribution' => $report->attribution(),
            'applicationStatuses' => $report->applicationStatuses(),
            'consultants' => $report->consultants(),
            'canExport' => $request->user()->can('exportLindungReports'),
            'exports' => self::EXPORTS,
        ]);
    }

    public function export(Request $request, string $type, RecordAudit $audit): StreamedResponse
    {
        Gate::authorize('exportLindungReports');
        abort_unless(in_array($type, self::EXPORTS, true), 404);

        $report = $this->report($request);
        [$header, $rows] = $this->table($report, $type);

        $audit->handle($request->user(), 'report.exported', null, new: [
            'report' => $type,
            'from' => $report->period->from->toDateString(),
            'until' => $report->period->until->toDateString(),
            'rows' => count($rows),
        ]);

        $name = 'lindung-'.$type.'-'.$report->period->from->toDateString().'-'.$report->period->until->toDateString().'.csv';

        return response()->streamDownload(function () use ($header, $rows): void {
            $handle = fopen('php://output', 'wb');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $header);

            foreach ($rows as $row) {
                fputcsv($handle, array_map(self::safeCell(...), $row));
            }

            fclose($handle);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Campaign tags come from links anyone can write. A cell starting with
     * =, +, - or @ is run as a formula when the file is opened in a
     * spreadsheet, so such text is prefixed with an apostrophe. Numbers are
     * left as numbers.
     */
    public static function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }

    private function report(Request $request): LindungReport
    {
        $user = $request->user();

        return new LindungReport(
            ReportPeriod::fromRequest($request),
            $user->can('assign', Lead::class) ? null : $user->activeLindungConsultant(),
        );
    }

    /**
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function table(LindungReport $report, string $type): array
    {
        $yes = fn (bool $value): string => $value ? __('lindung.panel.reports.yes') : __('lindung.panel.reports.no');
        $column = fn (string $key): string => __('lindung.panel.reports.columns.'.$key);
        $outcomes = fn (array $row): array => [$row['label'], $row['leads'], $row['consulted'], $row['applied'], $row['issued'], $row['conversion']];

        return match ($type) {
            'leads' => [
                array_map($column, ['reference', 'submitted', 'category', 'source', 'utm_source', 'utm_medium', 'utm_campaign', 'status', 'consultant', 'contacted', 'consulted', 'applied', 'issued']),
                $report->cohort()->map(fn (Lead $lead): array => [
                    $lead->lead_reference,
                    $lead->submitted_at->toDateTimeString(),
                    $lead->category->name,
                    $lead->source->label(),
                    $lead->utm_source,
                    $lead->utm_medium,
                    $lead->utm_campaign,
                    $lead->status->label(),
                    $lead->assignedConsultant?->consultant_code,
                    $yes((bool) $lead->contacted),
                    $yes((bool) $lead->consulted),
                    $yes((bool) $lead->applied),
                    $yes((bool) $lead->issued),
                ])->all(),
            ],
            'consultants' => [
                array_map($column, ['consultant', 'code', 'assigned', 'reached', 'response_hours', 'held', 'applied', 'issued', 'overdue']),
                array_map(fn (array $row): array => array_values($row), $report->consultants()),
            ],
            'sources' => [
                array_map($column, ['source', 'leads', 'consulted', 'applied', 'issued', 'conversion']),
                array_map($outcomes, $report->attribution()['sources']),
            ],
            'campaigns' => [
                array_map($column, ['campaign', 'leads', 'consulted', 'applied', 'issued', 'conversion']),
                array_map($outcomes, $report->attribution()['campaigns']),
            ],
        };
    }
}
