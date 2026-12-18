<?php

namespace App\Http\Controllers\Lindung\Panel;

use App\Actions\Lindung\ScheduleConsultation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lindung\CloseConsultationRequest;
use App\Http\Requests\Lindung\ScheduleConsultationRequest;
use App\Models\Lindung\Consultation;
use App\Models\Lindung\Lead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;

class ConsultationController extends Controller
{
    public function store(ScheduleConsultationRequest $request, Lead $lead, ScheduleConsultation $schedule): RedirectResponse
    {
        $schedule->book($request->user(), $lead, Date::parse($request->validated('scheduled_at')), $request->type(), $request->validated('meeting_link'));

        return back()->with('status', __('lindung.panel.work.consultation_booked'));
    }

    public function close(CloseConsultationRequest $request, Lead $lead, Consultation $consultation, ScheduleConsultation $schedule): RedirectResponse
    {
        $request->completed()
            ? $schedule->complete($request->user(), $consultation, $request->validated('notes'))
            : $schedule->cancel($request->user(), $consultation, $request->validated('notes'));

        return back()->with('status', __($request->completed() ? 'lindung.panel.work.consultation_completed' : 'lindung.panel.work.consultation_cancelled'));
    }
}
