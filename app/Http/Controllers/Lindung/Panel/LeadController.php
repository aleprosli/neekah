<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\RecordAudit;
use App\Enums\Lindung\ApplicationStatus;
use App\Enums\Lindung\AssignmentStatus;
use App\Enums\Lindung\ConsultationType;
use App\Enums\Lindung\LeadActivityType;
use App\Enums\Lindung\LeadSource;
use App\Enums\Lindung\LeadStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\ChangeLeadStatusRequest;
use App\Models\Lindung\Category;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\Lead;
use App\Models\Lindung\LeadActivity;
use App\Models\Lindung\Product;
use App\Support\TableFilter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Consultation requests: every one for those who assign them, and only their
 * own for a consultant. Opening one is logged, because it shows a customer's
 * contact details and message.
 */
class LeadController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lead::class);

        $categories = Category::ordered()->get();

        return view('lindung.panel.leads.index', [
            'columns' => [
                ['key' => 'reference', 'label' => __('lindung.panel.leads.reference')],
                ['key' => 'customer', 'label' => __('lindung.panel.leads.customer')],
                ['key' => 'category', 'label' => ucfirst(__('lindung.form.category'))],
                ['key' => 'source', 'label' => __('lindung.panel.leads.source')],
                ['key' => 'consultant', 'label' => __('lindung.panel.work.consultant')],
                ['key' => 'submitted', 'label' => __('lindung.panel.leads.submitted')],
                ['key' => 'badge', 'label' => __('lindung.panel.leads.status'), 'type' => 'html'],
            ],
            'filters' => [
                TableFilter::fromEnum('status', LeadStatus::cases(), TableFilter::requested($request, 'status', array_column(LeadStatus::cases(), 'value')), label: __('lindung.panel.leads.status')),
                [
                    'key' => 'category',
                    'label' => ucfirst(__('lindung.form.category')),
                    'value' => TableFilter::requested($request, 'category', $categories->pluck('slug')->all()),
                    'allLabel' => __('props.common.all'),
                    'allCount' => null,
                    'options' => $categories->map(fn (Category $category): array => ['value' => $category->slug, 'label' => $category->name])->all(),
                ],
                TableFilter::fromEnum('source', LeadSource::cases(), TableFilter::requested($request, 'source', array_column(LeadSource::cases(), 'value')), label: __('lindung.panel.leads.source')),
            ],
        ]);
    }

    /**
     * A page of leads, newest first. Search matches the reference, the name
     * and the phone number.
     */
    public function data(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Lead::class);

        $statuses = TableFilter::requestedEnums($request, 'status', LeadStatus::class);
        $sources = TableFilter::requestedEnums($request, 'source', LeadSource::class);
        $categories = TableFilter::requested($request, 'category', Category::pluck('slug')->all());

        $matching = Lead::query()
            ->when($request->user()->cannot('assign', Lead::class), fn ($query) => $query->where('assigned_consultant_id', $request->user()->activeLindungConsultant()?->id ?? 0))
            ->when($request->string('search')->trim()->toString(), function ($query, string $keyword): void {
                $like = '%'.$keyword.'%';
                $query->where(fn ($query) => $query->where('lead_reference', 'like', $like)
                    ->orWhereHas('customer', fn ($customer) => $customer->where('full_name', 'like', $like)->orWhere('phone', 'like', $like)));
            })
            ->when($categories, fn ($query) => $query->whereHas('category', fn ($category) => $category->whereIn('slug', $categories)))
            ->when($sources, fn ($query) => $query->whereIn('source', $sources))
            ->when($request->date('from'), fn ($query, $from) => $query->where('submitted_at', '>=', $from->startOfDay()))
            ->when($request->date('until'), fn ($query, $until) => $query->where('submitted_at', '<=', $until->endOfDay()));

        $leads = $matching->clone()
            ->with(['customer', 'category', 'assignedConsultant'])
            ->when($statuses, fn ($query) => $query->whereIn('status', $statuses))
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(min($request->integer('per_page', 20), 100));

        return response()->json([
            'data' => $leads->getCollection()->map(fn (Lead $lead): array => [
                'id' => $lead->id,
                'url' => route('lindung.panel.leads.show', $lead),
                'reference' => $lead->lead_reference,
                'customer' => $lead->customer->full_name,
                'category' => $lead->category->name,
                'source' => $lead->source->label(),
                'consultant' => $lead->assignedConsultant?->full_name ?? '—',
                'submitted' => $lead->submitted_at->diffForHumans(),
                'badge' => view('components.admin.status-pill', [
                    'label' => $lead->status->label(),
                    'tone' => $lead->status === LeadStatus::New ? 'amber' : ($lead->status->isOpen() ? 'sky' : 'muted'),
                ])->render(),
            ])->all(),
            'filters' => ['status' => TableFilter::countsByColumn($matching, 'status')],
            'meta' => [
                'total' => $leads->total(),
                'per_page' => $leads->perPage(),
                'current_page' => $leads->currentPage(),
                'last_page' => $leads->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, Lead $lead, RecordAudit $audit): View
    {
        Gate::authorize('view', $lead);

        $lead->load([
            'customer.user', 'category', 'consents', 'activities.user', 'assignedConsultant', 'currentAssignment',
            'consultations' => fn ($query) => $query->latest('scheduled_at'),
            'followUps' => fn ($query) => $query->orderBy('status')->orderBy('due_at'),
            'applications' => fn ($query) => $query->with(['product', 'statusLogs.changedBy'])->latest(),
        ]);

        $audit->handle($request->user(), 'lead.viewed', $lead);

        $user = $request->user();
        $isManager = $user->can('assign', Lead::class);

        return view('lindung.panel.leads.show', [
            'lead' => $lead,
            'activities' => $lead->activities->sortByDesc('activity_at')->map(fn (LeadActivity $activity): array => [
                'type' => $activity->activity_type->label(),
                'by' => $activity->user?->name,
                'description' => $activity->description,
                'at' => $activity->activity_at->translatedFormat('j M Y, g:i A'),
            ])->values(),
            'canAssign' => $isManager,
            'canRespond' => $user->can('respond', $lead),
            'awaitingAcceptance' => $lead->currentAssignment?->assignment_status === AssignmentStatus::Pending,
            'consultants' => $isManager
                ? Consultant::assignable()->withCount(['leads as open_leads' => fn ($query) => $query->open()])->orderBy('full_name')->get()
                : collect(),
            'statuses' => ChangeLeadStatusRequest::choicesFor($isManager),
            'activityTypes' => LeadActivityType::manual(),
            'consultationTypes' => ConsultationType::cases(),
            'products' => Product::published()->where('category_id', $lead->category_id)->orderBy('name')->get(),
            'applicationStatuses' => ApplicationStatus::settableBy($isManager),
        ]);
    }
}
