<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\ManageFollowUp;
use App\Enums\Lindung\FollowUpStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\StoreFollowUpRequest;
use App\Models\Lindung\FollowUp;
use App\Models\Lindung\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;

class FollowUpController extends Controller
{
    public function store(StoreFollowUpRequest $request, Lead $lead, ManageFollowUp $followUps): RedirectResponse
    {
        $followUps->add($lead, $request->validated('title'), Date::parse($request->validated('due_at')), $request->validated('description'));

        return back()->with('status', __('lindung.panel.work.followup_added'));
    }

    public function complete(Request $request, Lead $lead, FollowUp $followUp, ManageFollowUp $followUps): RedirectResponse
    {
        Gate::authorize('work', $lead);
        abort_unless($followUp->status === FollowUpStatus::Pending, 404);

        $followUps->complete($request->user(), $followUp);

        return back()->with('status', __('lindung.panel.work.followup_completed'));
    }
}
