<?php

namespace App\Support\Lindung;

use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\ConsultationStatus;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadSource;
use App\Models\Lindung\Application;
use App\Models\Lindung\Category;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Lead;
use App\Models\Lindung\LeadActivity;
use App\Models\Lindung\LeadAssignment;
use Illuminate\Support\Collection;

/**
 * Every Lindung figure for one period, and optionally one consultant.
 *
 * The lead figures follow a cohort: the leads submitted in the period, and
 * how far each of them has got by now. So "issued" means leads from this
 * period with an issued application, whenever it was issued, and the
 * conversion rate is issued leads over all leads of the period. Consultant
 * figures are the other way round: what the consultant did inside the period.
 *
 * Nothing here carries a customer's name, phone or message.
 */
class LindungReport
{
    /** @var Collection<int, Lead>|null */
    private ?Collection $cohort = null;

    public function __construct(public readonly ReportPeriod $period, public readonly ?Consultant $consultant = null) {}

    /**
     * The period's leads, each flagged with how far it has got.
     *
     * @return Collection<int, Lead>
     */
    public function cohort(): Collection
    {
        return $this->cohort ??= Lead::query()
            ->whereBetween('submitted_at', [$this->period->from, $this->period->until])
            ->when($this->consultant, fn ($query, Consultant $consultant) => $query->where('assigned_consultant_id', $consultant->id))
            ->with(['category', 'assignedConsultant'])
            ->withExists([
                'activities as contacted' => fn ($query) => $query->whereIn('activity_type', [LeadActivityType::Call, LeadActivityType::WhatsApp, LeadActivityType::Meeting]),
                'consultations as consulted' => fn ($query) => $query->where('status', ConsultationStatus::Completed),
                'applications as applied' => fn ($query) => $query->whereNotNull('submitted_at'),
                'applications as issued' => fn ($query) => $query->where('status', ApplicationStatus::Issued),
            ])
            ->orderBy('submitted_at')
            ->get();
    }

    /**
     * @return array<string, int|float|null>
     */
    public function totals(): array
    {
        $leads = $this->cohort();
        $count = $leads->count();

        return [
            'leads' => $count,
            'customers' => $leads->pluck('customer_id')->unique()->count(),
            'assigned' => $leads->whereNotNull('assigned_consultant_id')->count(),
            'contacted' => $leads->where('contacted', true)->count(),
            'consulted' => $leads->where('consulted', true)->count(),
            'applied' => $leads->where('applied', true)->count(),
            'issued' => $leads->where('issued', true)->count(),
            'conversion' => $count > 0 ? round($leads->where('issued', true)->count() / $count * 100, 1) : null,
        ];
    }

    /**
     * Leads per day for a short period, per month for a long one.
     *
     * @return list<array{label: string, value: int}>
     */
    public function trend(): array
    {
        $monthly = $this->period->from->diffInDays($this->period->until) > 62;
        $cursor = $monthly ? $this->period->from->startOfMonth() : $this->period->from;
        $counts = $this->cohort()->countBy(fn (Lead $lead): string => $lead->submitted_at->format($monthly ? 'Y-m' : 'Y-m-d'));
        $points = [];

        while ($cursor->lte($this->period->until)) {
            $points[] = [
                'label' => $cursor->translatedFormat($monthly ? 'M Y' : 'j M'),
                'value' => $counts->get($cursor->format($monthly ? 'Y-m' : 'Y-m-d'), 0),
            ];
            $cursor = $monthly ? $cursor->addMonthNoOverflow() : $cursor->addDay();
        }

        return $points;
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    public function funnel(): array
    {
        $totals = $this->totals();

        return collect(['leads', 'contacted', 'consulted', 'applied', 'issued'])
            ->map(fn (string $stage): array => ['label' => __('lindung.panel.reports.stage.'.$stage), 'value' => $totals[$stage]])
            ->all();
    }

    /**
     * @return list<array{label: string, value: int}>
     */
    public function byCategory(): array
    {
        $counts = $this->cohort()->countBy('category_id');

        return Category::ordered()->get()
            ->map(fn (Category $category): array => ['label' => $category->name, 'value' => $counts->get($category->id, 0)])
            ->all();
    }

    /**
     * Where the period's leads came from and how far each source's leads got.
     * By source, then by campaign tag.
     *
     * @return array{sources: list<array<string, mixed>>, campaigns: list<array<string, mixed>>}
     */
    public function attribution(): array
    {
        $row = fn (string $label, Collection $leads): array => [
            'label' => $label,
            'leads' => $leads->count(),
            'consulted' => $leads->where('consulted', true)->count(),
            'applied' => $leads->where('applied', true)->count(),
            'issued' => $leads->where('issued', true)->count(),
            'conversion' => $leads->isEmpty() ? null : round($leads->where('issued', true)->count() / $leads->count() * 100, 1),
        ];

        return [
            'sources' => $this->cohort()->groupBy(fn (Lead $lead): string => $lead->source->value)
                ->map(fn (Collection $leads, string $source): array => $row(LeadSource::from($source)->label(), $leads))
                ->sortByDesc('leads')->values()->all(),
            'campaigns' => $this->cohort()->filter(fn (Lead $lead): bool => filled($lead->utm_campaign))
                ->groupBy('utm_campaign')
                ->map(fn (Collection $leads, string $campaign): array => $row($campaign, $leads))
                ->sortByDesc('leads')->values()->all(),
        ];
    }

    /**
     * Applications as they stand now, whatever their age.
     *
     * @return list<array{label: string, value: int}>
     */
    public function applicationStatuses(): array
    {
        $counts = Application::query()
            ->when($this->consultant, fn ($query, Consultant $consultant) => $query->where('consultant_id', $consultant->id))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return collect(ApplicationStatus::cases())
            ->map(fn (ApplicationStatus $status): array => ['label' => $status->label(), 'value' => (int) $counts->get($status->value, 0)])
            ->filter(fn (array $row): bool => $row['value'] > 0)
            ->values()->all();
    }

    /**
     * What each consultant did inside the period. The response time is the
     * median hours from being given a lead to first reaching the customer.
     *
     * @return list<array<string, mixed>>
     */
    public function consultants(): array
    {
        [$from, $until] = [$this->period->from, $this->period->until];

        $consultants = Consultant::query()
            ->when($this->consultant, fn ($query, Consultant $consultant) => $query->whereKey($consultant->id))
            ->withCount([
                'consultations as held' => fn ($query) => $query->where('status', ConsultationStatus::Completed)->whereBetween('completed_at', [$from, $until]),
                'followUps as overdue' => fn ($query) => $query->pending()->where('due_at', '<', now()),
            ])
            ->orderBy('full_name')
            ->get();

        $ids = $consultants->modelKeys();
        $assignments = LeadAssignment::whereIn('consultant_id', $ids)->whereBetween('assigned_at', [$from, $until])->get();
        $applications = Application::whereIn('consultant_id', $ids)->get(['consultant_id', 'submitted_at', 'issued_at']);
        $contacts = LeadActivity::query()
            ->whereIn('lead_id', $assignments->pluck('lead_id')->unique())
            ->whereIn('activity_type', [LeadActivityType::Call, LeadActivityType::WhatsApp, LeadActivityType::Meeting])
            ->get(['lead_id', 'user_id', 'activity_at'])
            ->groupBy('lead_id');

        return $consultants->map(function (Consultant $consultant) use ($assignments, $applications, $contacts, $from, $until): array {
            $own = $assignments->where('consultant_id', $consultant->id);
            $hours = $own->map(function (LeadAssignment $assignment) use ($contacts, $consultant): ?float {
                $first = ($contacts->get($assignment->lead_id) ?? collect())
                    ->where('user_id', $consultant->user_id)
                    ->filter(fn (LeadActivity $activity): bool => $activity->activity_at->gte($assignment->assigned_at))
                    ->min('activity_at');

                return $first ? round($assignment->assigned_at->diffInMinutes($first) / 60, 1) : null;
            })->filter(fn (?float $value): bool => $value !== null);
            $theirs = $applications->where('consultant_id', $consultant->id);

            return [
                'name' => $consultant->full_name,
                'code' => $consultant->consultant_code,
                'assigned' => $own->count(),
                'reached' => $hours->count(),
                'response_hours' => $hours->isEmpty() ? null : $hours->median(),
                'held' => $consultant->held,
                'applied' => $theirs->filter(fn (Application $application): bool => $application->submitted_at?->between($from, $until) ?? false)->count(),
                'issued' => $theirs->filter(fn (Application $application): bool => $application->issued_at?->between($from, $until) ?? false)->count(),
                'overdue' => $consultant->overdue,
            ];
        })->all();
    }
}
