<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\ManageApplication;
use App\Enums\Lindung\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\ChangeApplicationStatusRequest;
use App\Http\Requests\Lindung\OpenApplicationRequest;
use App\Models\Lindung\Application;
use App\Models\Lindung\Lead;
use App\Support\TableFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Applications across leads: every one for those who assign leads, a
 * consultant's own otherwise. They are opened and moved from the lead page.
 */
class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lead::class);

        return view('lindung.panel.applications.index', [
            'columns' => [
                ['key' => 'reference', 'label' => __('lindung.panel.applications.reference')],
                ['key' => 'lead', 'label' => __('lindung.panel.leads.reference')],
                ['key' => 'plan', 'label' => __('lindung.panel.applications.plan_name')],
                ['key' => 'consultant', 'label' => __('lindung.panel.work.consultant')],
                ['key' => 'updated', 'label' => __('lindung.panel.applications.updated')],
                ['key' => 'badge', 'label' => __('lindung.panel.leads.status'), 'type' => 'html'],
            ],
            'filters' => [
                TableFilter::fromEnum('status', ApplicationStatus::cases(), TableFilter::requested($request, 'status', array_column(ApplicationStatus::cases(), 'value')), label: __('lindung.panel.leads.status')),
            ],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Lead::class);

        $statuses = TableFilter::requestedEnums($request, 'status', ApplicationStatus::class);

        $matching = Application::query()
            ->when($request->user()->cannot('assign', Lead::class), fn ($query) => $query->where('consultant_id', $request->user()->activeLindungConsultant()?->id ?? 0))
            ->when($request->string('search')->trim()->toString(), function ($query, string $keyword): void {
                $like = '%'.$keyword.'%';
                $query->where(fn ($query) => $query->where('application_reference', 'like', $like)
                    ->orWhere('operator_reference', 'like', $like)
                    ->orWhereHas('lead', fn ($lead) => $lead->where('lead_reference', 'like', $like)));
            });

        $applications = $matching->clone()
            ->with(['lead', 'product', 'consultant'])
            ->when($statuses, fn ($query) => $query->whereIn('status', $statuses))
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(min($request->integer('per_page', 20), 100));

        return response()->json([
            'data' => $applications->getCollection()->map(fn (Application $application): array => [
                'id' => $application->id,
                'url' => route('lindung.panel.leads.show', $application->lead).'#permohonan',
                'reference' => $application->application_reference,
                'lead' => $application->lead->lead_reference,
                'plan' => $application->planLabel() ?? '—',
                'consultant' => $application->consultant->full_name,
                'updated' => $application->updated_at->diffForHumans(),
                'badge' => view('components.admin.status-pill', ['label' => $application->status->label(), 'tone' => $application->status->tone()])->render(),
            ])->all(),
            'filters' => ['status' => TableFilter::countsByColumn($matching, 'status')],
            'meta' => [
                'total' => $applications->total(),
                'per_page' => $applications->perPage(),
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
            ],
        ]);
    }

    public function store(OpenApplicationRequest $request, Lead $lead, ManageApplication $applications): RedirectResponse
    {
        $application = $applications->open($request->user(), $lead, $request->product(), $request->validated('plan_name'));

        return back()->with('status', __('lindung.panel.applications.opened', ['reference' => $application->application_reference]));
    }

    public function changeStatus(ChangeApplicationStatusRequest $request, Lead $lead, Application $application, ManageApplication $applications): RedirectResponse
    {
        $applications->changeStatus($request->user(), $application, $request->status(), $request->validated('operator_reference'), $request->validated('note'));

        return back()->with('status', __('lindung.panel.applications.status_changed', ['reference' => $application->application_reference, 'status' => $request->status()->label()]));
    }
}
