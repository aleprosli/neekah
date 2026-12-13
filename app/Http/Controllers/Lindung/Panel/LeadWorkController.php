<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\AssignLead;
use App\Actions\Lindung\ChangeLeadStatus;
use App\Actions\Lindung\LogLeadActivity;
use App\Actions\Lindung\RespondToAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\AssignLeadRequest;
use App\Http\Requests\Lindung\ChangeLeadStatusRequest;
use App\Http\Requests\Lindung\LogLeadActivityRequest;
use App\Http\Requests\Lindung\RequestReassignmentRequest;
use App\Models\Lindung\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * What is done to a lead from its page: assigning it, the consultant's
 * answer, logging contact and moving its status.
 */
class LeadWorkController extends Controller
{
    public function assign(AssignLeadRequest $request, Lead $lead, AssignLead $assignLead): RedirectResponse
    {
        $consultant = $request->consultant();

        $assignLead->handle($request->user(), $lead, $consultant);

        return back()->with('status', __('lindung.panel.work.assigned', ['name' => $consultant->full_name]));
    }

    public function accept(Request $request, Lead $lead, RespondToAssignment $respond): RedirectResponse
    {
        Gate::authorize('respond', $lead);

        $respond->accept($request->user(), $lead);

        return back()->with('status', __('lindung.panel.work.accepted'));
    }

    public function requestReassignment(RequestReassignmentRequest $request, Lead $lead, RespondToAssignment $respond): RedirectResponse
    {
        $respond->requestReassignment($request->user(), $lead, $request->validated('reason'));

        return back()->with('status', __('lindung.panel.work.reassignment_requested'));
    }

    public function logActivity(LogLeadActivityRequest $request, Lead $lead, LogLeadActivity $log): RedirectResponse
    {
        $log->handle($request->user(), $lead, $request->type(), $request->validated('description'));

        return back()->with('status', __('lindung.panel.work.logged'));
    }

    public function changeStatus(ChangeLeadStatusRequest $request, Lead $lead, ChangeLeadStatus $change): RedirectResponse
    {
        $change->handle($request->user(), $lead, $request->status(), $request->validated('note'));

        return back()->with('status', __('lindung.panel.work.status_changed', ['status' => $request->status()->label()]));
    }
}
