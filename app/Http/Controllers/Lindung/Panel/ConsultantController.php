<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\ReviewConsultantLicense;
use App\Actions\Lindung\SaveConsultant;
use App\Enums\Lindung\AppointmentStatus;
use App\Enums\Lindung\LicenseStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\SaveConsultantRequest;
use App\Http\Requests\Lindung\StoreLicenseRequest;
use App\Models\Lindung\Consultant;
use App\Models\Lindung\ConsultantLicense;
use App\Support\VueProps;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * The agency's consultants: who they are, whether they are appointed, the
 * registrations that let them advise, and how many open leads each holds.
 */
class ConsultantController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Consultant::class);

        $consultants = Consultant::query()
            ->withCount(['leads as open_leads' => fn ($query) => $query->open()])
            ->withExists(['licenses as licensed' => fn ($query) => $query->inForce()])
            ->orderBy('full_name')
            ->get();

        return view('lindung.panel.consultants.index', [
            'form' => $request->user()->can('create', Consultant::class) ? VueProps::for(['sections' => [[
                'id' => 'consultant',
                'icon' => '🛡️',
                'label' => __('lindung.panel.consultants.add_title'),
                'title' => __('lindung.panel.consultants.add_title'),
                'description' => __('lindung.panel.consultants.add_description'),
                'action' => route('lindung.panel.consultants.store'),
                'submit' => __('lindung.panel.consultants.add_submit'),
                'columns' => true,
                'fields' => [
                    ['name' => 'account_email', 'label' => __('lindung.panel.consultants.account_email'), 'type' => 'email', 'value' => old('account_email', ''), 'required' => true, 'help' => __('lindung.panel.staff.email_help')],
                    ...$this->detailFields(null),
                ],
            ]]]) : null,
            'columns' => [
                ['key' => 'name', 'label' => __('lindung.panel.staff.name')],
                ['key' => 'code', 'label' => __('lindung.panel.consultants.code')],
                ['key' => 'open_leads', 'label' => __('lindung.panel.consultants.open_leads')],
                ['key' => 'badge', 'label' => __('lindung.panel.consultants.appointment_status'), 'type' => 'html'],
            ],
            'rows' => $consultants->map(fn (Consultant $consultant): array => [
                'id' => $consultant->id,
                'url' => route('lindung.panel.consultants.edit', $consultant),
                'name' => $consultant->full_name,
                'code' => $consultant->consultant_code,
                'open_leads' => $consultant->open_leads,
                'badge' => view('components.admin.status-pill', self::standing($consultant))->render(),
            ])->all(),
        ]);
    }

    public function store(SaveConsultantRequest $request, SaveConsultant $save): RedirectResponse
    {
        $consultant = $save->create($request->user(), $request->account(), $request->validated());

        return to_route('lindung.panel.consultants.edit', $consultant)->with('status', __('lindung.panel.consultants.added', ['name' => $consultant->full_name]));
    }

    public function edit(Request $request, Consultant $consultant): View
    {
        Gate::authorize('view', $consultant);

        $consultant->load(['licenses.verifiedBy', 'user']);
        $canEdit = $request->user()->can('update', $consultant);

        return view('lindung.panel.consultants.edit', [
            'consultant' => $consultant,
            'standing' => self::standing($consultant),
            'canEdit' => $canEdit,
            'form' => $canEdit ? VueProps::for(['sections' => [
                [
                    'id' => 'details',
                    'icon' => '🛡️',
                    'label' => __('lindung.panel.consultants.details'),
                    'title' => __('lindung.panel.consultants.details'),
                    'description' => __('lindung.panel.consultants.details_description', ['account' => $consultant->user->email]),
                    'action' => route('lindung.panel.consultants.update', $consultant),
                    'submit' => __('lindung.panel.consultants.save'),
                    'columns' => true,
                    'fields' => $this->detailFields($consultant),
                ],
                [
                    'id' => 'license',
                    'icon' => '📜',
                    'label' => __('lindung.panel.consultants.add_license'),
                    'title' => __('lindung.panel.consultants.add_license'),
                    'description' => __('lindung.panel.consultants.add_license_description'),
                    'action' => route('lindung.panel.consultants.licenses.store', $consultant),
                    'submit' => __('lindung.panel.consultants.add_license'),
                    'columns' => true,
                    'fields' => [
                        ['name' => 'operator_name', 'label' => __('lindung.panel.consultants.operator'), 'value' => old('operator_name', ''), 'required' => true],
                        ['name' => 'registration_number', 'label' => __('lindung.panel.consultants.registration'), 'value' => old('registration_number', ''), 'required' => true],
                        ['name' => 'qualification_type', 'label' => __('lindung.panel.consultants.qualification'), 'value' => old('qualification_type', ''), 'required' => true, 'help' => __('lindung.panel.consultants.qualification_help')],
                        ['name' => 'valid_from', 'label' => __('lindung.panel.consultants.valid_from'), 'type' => 'date', 'value' => old('valid_from', ''), 'required' => true],
                        ['name' => 'valid_until', 'label' => __('lindung.panel.consultants.valid_until'), 'type' => 'date', 'value' => old('valid_until', ''), 'help' => __('lindung.panel.consultants.valid_until_help')],
                    ],
                ],
            ]]) : null,
        ]);
    }

    public function update(SaveConsultantRequest $request, Consultant $consultant, SaveConsultant $save): RedirectResponse
    {
        $save->update($request->user(), $consultant, $request->validated());

        return back()->with('status', __('lindung.panel.consultants.saved'));
    }

    public function storeLicense(StoreLicenseRequest $request, Consultant $consultant, ReviewConsultantLicense $licenses): RedirectResponse
    {
        $licenses->add($request->user(), $consultant, $request->validated());

        return back()->with('status', __('lindung.panel.consultants.license_added'));
    }

    public function reviewLicense(Request $request, Consultant $consultant, ConsultantLicense $license, ReviewConsultantLicense $licenses): RedirectResponse
    {
        Gate::authorize('update', $consultant);

        $decision = LicenseStatus::from($request->validate([
            'decision' => ['required', Rule::in([LicenseStatus::Verified->value, LicenseStatus::Rejected->value])],
        ])['decision']);

        $licenses->decide($request->user(), $license, $decision);

        return back()->with('status', __('lindung.panel.consultants.license_'.$decision->value));
    }

    /**
     * The pill for a consultant: their appointment, or why an active one
     * still cannot be given leads.
     *
     * @return array{label: string, tone: string}
     */
    public static function standing(Consultant $consultant): array
    {
        $licensed = $consultant->licensed ?? $consultant->licenses()->inForce()->exists();

        return match (true) {
            $consultant->appointment_status === AppointmentStatus::Active && $licensed => ['label' => __('lindung.panel.consultants.assignable'), 'tone' => 'emerald'],
            $consultant->appointment_status === AppointmentStatus::Active => ['label' => __('lindung.panel.consultants.no_license'), 'tone' => 'amber'],
            $consultant->appointment_status === AppointmentStatus::Pending => ['label' => $consultant->appointment_status->label(), 'tone' => 'sky'],
            default => ['label' => $consultant->appointment_status->label(), 'tone' => 'red'],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function detailFields(?Consultant $consultant): array
    {
        return array_values(array_filter([
            ['name' => 'consultant_code', 'label' => __('lindung.panel.consultants.code'), 'value' => old('consultant_code', $consultant?->consultant_code ?? ''), 'required' => true, 'help' => __('lindung.panel.consultants.code_help')],
            ['name' => 'full_name', 'label' => ucfirst(__('lindung.form.full_name')), 'value' => old('full_name', $consultant?->full_name ?? ''), 'required' => true],
            ['name' => 'phone', 'label' => ucfirst(__('lindung.form.phone')), 'type' => 'tel', 'value' => old('phone', $consultant?->phone ?? ''), 'required' => true],
            ['name' => 'email', 'label' => ucfirst(__('lindung.form.email')), 'type' => 'email', 'value' => old('email', $consultant?->email ?? ''), 'required' => true, 'help' => __('lindung.panel.consultants.email_help')],
            $consultant ? ['name' => 'appointment_status', 'label' => __('lindung.panel.consultants.appointment_status'), 'type' => 'select', 'value' => old('appointment_status', $consultant->appointment_status->value), 'required' => true,
                'options' => array_map(fn (AppointmentStatus $status): array => ['value' => $status->value, 'label' => $status->label()], AppointmentStatus::cases())] : null,
        ]));
    }
}
