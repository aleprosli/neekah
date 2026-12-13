<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\AssignmentStatus;
use App\Enums\Lindung\ConsultationStatus;
use App\Enums\Lindung\LeadSource;
use App\Enums\Lindung\LeadStatus;
use App\Http\Controllers\Controller;
use App\Models\Lindung\Category;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Consultation;
use App\Models\Lindung\FollowUp;
use App\Models\Lindung\Lead;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The Lindung panel's first page. Those who see every lead get the figures;
 * a consultant gets their own agenda; an editor has nothing here yet.
 *
 * Leads and customers are counted apart: one person asking about two
 * categories is two leads and one customer.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->cannot('assign', Lead::class)) {
            return view('lindung.panel.dashboard', ['kpis' => null, 'agenda' => ($consultant = $user->activeLindungConsultant()) ? $this->agenda($consultant) : null]);
        }

        $sources = Lead::selectRaw('source, count(*) as total')->groupBy('source')->pluck('total', 'source');

        return view('lindung.panel.dashboard', [
            'agenda' => ($consultant = $user->activeLindungConsultant()) ? $this->agenda($consultant) : null,
            'kpis' => [
                ['label' => __('lindung.panel.dashboard.total_leads'), 'value' => Lead::count(), 'hint' => __('lindung.panel.dashboard.total_leads_hint')],
                ['label' => __('lindung.panel.dashboard.new_leads'), 'value' => Lead::where('status', LeadStatus::New)->count(), 'hint' => __('lindung.panel.dashboard.new_leads_hint')],
                ['label' => __('lindung.panel.dashboard.unassigned'), 'value' => Lead::open()->whereNull('assigned_consultant_id')->count(), 'hint' => __('lindung.panel.dashboard.unassigned_hint')],
                ['label' => __('lindung.panel.dashboard.last_7_days'), 'value' => Lead::where('submitted_at', '>=', now()->subDays(7))->count(), 'hint' => __('lindung.panel.dashboard.last_7_days_hint')],
                ['label' => __('lindung.panel.dashboard.customers'), 'value' => Lead::distinct()->count('customer_id'), 'hint' => __('lindung.panel.dashboard.customers_hint')],
            ],
            'byCategory' => Category::ordered()->withCount('leads')->get()
                ->map(fn (Category $category): array => ['label' => $category->name, 'value' => $category->leads_count])->all(),
            'bySource' => collect(LeadSource::cases())
                ->map(fn (LeadSource $source): array => ['label' => $source->label(), 'value' => (int) $sources->get($source->value, 0)])
                ->filter(fn (array $row): bool => $row['value'] > 0)
                ->values()->all(),
        ]);
    }

    /**
     * What a consultant has on: their open leads, the next consultations and
     * the follow-ups still to do, late ones first.
     *
     * @return array{open_leads: int, applications_active: int, applications_issued: int, awaiting: int, consultations: Collection<int, Consultation>, follow_ups: Collection<int, FollowUp>}
     */
    private function agenda(Consultant $consultant): array
    {
        return [
            'open_leads' => $consultant->leads()->open()->count(),
            'applications_active' => $consultant->applications()->active()->count(),
            'applications_issued' => $consultant->applications()->where('status', ApplicationStatus::Issued)->count(),
            'awaiting' => $consultant->leads()->open()->whereHas('currentAssignment', fn ($query) => $query->where('assignment_status', AssignmentStatus::Pending))->count(),
            'consultations' => $consultant->consultations()->with('lead.category')
                ->where('status', ConsultationStatus::Scheduled)->where('scheduled_at', '>=', today())
                ->orderBy('scheduled_at')->limit(10)->get(),
            'follow_ups' => $consultant->followUps()->with('lead')->pending()->orderBy('due_at')->limit(10)->get(),
        ];
    }
}
